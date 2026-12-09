# NAA ArchiveVault by Faa

**Explore History Through Archives** — a student-designed prototype digital
archive exploration portal, built using the National Archives of Australia
(NAA) as a study case.

> This is a university semester project prototype. It is **not** an official
> National Archives of Australia website or system, and it does not replace
> NAA's existing archival systems. All archive records use dummy/sample
> metadata and are not verified NAA collection records.

---

## Tech stack

- Front-end: HTML, CSS, Vanilla JavaScript (no frameworks, no external libraries; fonts Inter + Source Serif 4 load from Google Fonts with system fallbacks)
- Back-end: PHP 7.4+ / 8.x (procedural, PDO for database access, prepared statements throughout)
- Database: MySQL
- No external APIs are used

## Project structure

```
naaarchivevaultbyfaa/
├── index.php               Homepage
├── explore.php             Explore by theme / category / period
├── collections.php         Full collection browse + filters
├── archive-detail.php      Single archive record detail page
├── search.php              Keyword search
├── about.php               About / disclaimer page
├── register.php            Public membership form (Join)
│
├── login.php               Admin login (session-based auth)
├── logout.php              Destroys the admin session
├── admin-dashboard.php     Summary dashboard
├── admin-archives.php      Archive data table + admin search
├── admin-add.php           Create a new archive record
├── admin-edit.php          Update an existing archive record
├── admin-delete.php        Delete confirmation + deletion
├── admin-members.php       Registered members
├── admin-loans.php         Record / review loans
│
├── style.css               All styling (linked as href="style.css")
├── script.js               Animations, mobile nav, dropzone upload, lightbox, form helpers
│
├── layout/                 VIEW partials (include'd by the pages)
│   ├── header.php / footer.php               Public site layout
│   ├── admin-header.php / admin-footer.php   Admin dashboard layout
│   ├── archive-card.php                      Reusable archive card / feed row
│   └── admin-form.php                        Shared add/edit form + image dropzone
│
├── service/                MODEL / data tier
│   ├── database.php        PDO connection (env vars or local defaults)
│   ├── functions.php       Entry point: loads every module below
│   ├── archive.php         koleksi_arsip queries (SELECT / INSERT / UPDATE / DELETE)
│   ├── member.php          anggota registration + validation
│   ├── loan.php            peminjaman + detail_peminjaman
│   ├── helpers.php         e(), image upload, pagination
│   └── auth.php            Admin session guard + CSRF helpers
│
├── images/                 Sample/placeholder SVG images for prototype records
├── uploads/                Images uploaded by the admin (must be writable)
│
└── database/
    └── archivevault.sql   Schema + sample data (12 archive records, 1 admin user)
```

## Setup instructions (XAMPP or Laragon)

1. **Copy the project folder**
   - XAMPP: copy the whole `naaarchivevaultbyfaa` folder into `htdocs/`
     (e.g. `C:\xampp\htdocs\naaarchivevaultbyfaa`).
   - Laragon: copy it into `www/` (e.g. `C:\laragon\www\naaarchivevaultbyfaa`).

2. **Start Apache and MySQL** from the XAMPP or Laragon control panel.

3. **Create the database**
   - Open phpMyAdmin (`http://localhost/phpmyadmin`).
   - Click **Import**, choose `database/archivevault.sql`, and run the import.
   - This creates the `archivevault` database with the normalised (3NF) tables
     `koleksi_arsip`, `kategori`, `tema`, `anggota`, `minat_anggota`, `peminjaman`,
     `detail_peminjaman` and `pengguna`, one default admin account (`admin` / `admin123`),
     and 12 sample archive records.
   - Alternatively, from a terminal:
     ```
     mysql -u root -p < database/archivevault.sql
     ```

4. **Check the database credentials**
   - Open `service/database.php`.
   - The defaults (`DB_HOST = localhost`, `DB_USER = root`, `DB_PASS = ''`)
     match a standard XAMPP/Laragon install. Update them if your local MySQL
     uses a different username/password.

5. **Open the site**
   - Visit `http://localhost/naaarchivevaultbyfaa/` in your browser.

6. **Uploads folder**
   - Admin image uploads are saved to `uploads/`. On XAMPP/Laragon on
     Windows this works out of the box; on Linux/macOS make sure the web server
     can write to it (`chmod 755` or `chown` to the web user).
   - Images are limited to 5 MB. If larger files fail, raise `upload_max_filesize`
     and `post_max_size` in `php.ini` and restart Apache.

7. **Admin login**
   - Go to **Admin Login** in the header, or visit
     `http://localhost/naaarchivevaultbyfaa/login.php`.
   - Demo credentials:
     - Username: `admin`
     - Password: `admin123`
   - Admin pages (`admin-*.php`) are protected by a
     session check (`service/auth.php`) and will redirect unauthenticated
     visitors back to the login page.

## What's new in this version

- **Redesign**: modern editorial look inspired by Medium, strictly two colours
  (`#000000` and `#ECE9E4`), rounded shapes, and scroll/hover/page animations
  (all respect the "reduce motion" setting and the site still works without JavaScript).
- **Real image upload**: Add/Edit archive now has a drag-and-drop uploader with live
  preview. Files are validated (JPG/PNG/WebP/GIF, max 5 MB), stored under a random
  name in `uploads/`, and removed automatically when replaced or deleted.
- **Detail page**: article-style layout, full-size image lightbox, copy-link button,
  related records, and clear fallbacks so a record never looks empty.
- **Browsing**: pagination, sorting, keyword highlighting, better empty states.
- **Admin**: dashboard chart, thumbnails in the table, next Archive ID suggested
  automatically, stricter validation (category/theme/status whitelists, required
  description), CSRF protection on every form, basic login lock-out after 5 failed
  attempts.
- **Fixes**: unreadable light-on-light text on the homepage call-to-action, invisible
  Logout button in the admin sidebar, double-escaped page titles, admin search not
  matching Archive IDs.

## Core features implemented

- **Explore**: browse archives by Theme, Category and Period, with facets
  that combine together (e.g. Immigration + Photograph + 1946–1969).
- **Search**: keyword search across title, description, creator, theme,
  category and year, using a `LIKE`-based prepared statement query.
- **Filters**: the Collections page lets visitors filter by theme, category
  and a year range at the same time.
- **Archive detail pages**: full metadata, a historical context note (clearly
  marked as prototype content), and a digital availability status with a
  "View Digital Copy" link to a sample placeholder image where applicable.
- **Admin CRUD**: add, view, edit and delete archive records (with image upload), all through
  prepared statements, with a delete confirmation step and success notices.
- **Authentication**: passwords are hashed with `password_hash()` and checked
  with `password_verify()`; sessions gate access to the admin area.
- **Responsive design**: layouts adapt down to mobile screen widths, with a
  collapsible navigation menu.

## Notes for markers / reviewers

- Every database query in this project uses PDO prepared statements —
  no raw string interpolation into SQL.
- Search intentionally uses simple `LIKE` queries (portable across MySQL-compatible
  cloud databases such as TiDB, where `FULLTEXT` indexes are not available).
- Sample images are simple generated SVG placeholders, clearly labelled as
  prototype content, standing in for real digitised archive material.


## Coursework features added (Tugas 9–13)

The visual design and page layouts are unchanged; the palette was swapped to the
"autumn leaves" colours (see the header of `style.css`). Added on top:

| Task | Feature | Where |
|------|---------|-------|
| 9  | Server-side validated member registration | `register.php`, `validateMemberForm()` |
| 10 | Main table `koleksi_arsip` in database | `database/archivevault.sql` |
| 11 | 3NF model, M:N tables | `database/archivevault.sql` |
| 12 | Optimised SQL (explicit columns, JOIN on PK/FK, WHERE/ORDER BY/LIMIT) | `service/archive.php`, `database/queries.sql` |
| 13 | 3-tier integration: form POST → INSERT → dynamic catalogue, sessions, modular layout | `admin-add.php`, `collections.php`, `service/database.php`, `layout/header.php` |
| —  | Members list and loan recording (peminjaman + detail) | `admin-members.php`, `admin-loans.php` |

Deployment (GitHub → cloud MySQL → Render): see `DEPLOY.md`.
