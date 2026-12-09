<?php
/**
 * SERVICE — koleksi_arsip (+ kategori, tema): option lists, SELECT queries, INSERT/UPDATE/DELETE.
 * Every value is bound through PDO prepared statements.
 */

const PER_PAGE_PUBLIC   = 9;
const PER_PAGE_ADMIN    = 10;

/* =========================================================
   Data model (3NF, Tugas 11): koleksi_arsip + kategori + tema.
   The queries below expose the columns under the same keys the
   templates have always used (archive_id, title, category ...), so
   the pages do not need to know the physical column names.
   ========================================================= */
const ARCHIVE_COLUMNS =
    'k.id_koleksi AS id, k.nomor_inventaris AS archive_id, k.judul_koleksi AS title, '
  . 'kt.nama_kategori AS category, tm.nama_tema AS theme, k.tahun_perolehan AS year, '
  . 'k.pencipta AS creator, k.deskripsi AS description, k.lokasi AS location, '
  . 'k.status_akses AS access_status, k.ketersediaan_digital AS digital_availability, '
  . 'k.gambar AS image, k.tanggal_masuk AS created_at, k.diperbarui AS updated_at';
const ARCHIVE_FROM =
    'koleksi_arsip k JOIN kategori kt ON k.id_kategori = kt.id_kategori JOIN tema tm ON k.id_tema = tm.id_tema';

/* =========================================================
   Option lists (used by filters, forms and validation)
   ========================================================= */

function getThemeList() {
    return ['Government', 'Immigration', 'Social Life', 'War & Military', 'Education', 'Culture & Heritage', 'Australian Society'];
}

function getCategoryList() {
    return ['Document', 'Photograph', 'Poster', 'Audiovisual', 'Digital Record'];
}

function getAccessStatusList() {
    return ['Open', 'Restricted', 'Closed'];
}

function getAvailabilityList() {
    return ['Digital Copy Available', 'Digital Copy Unavailable', 'Access Information Required'];
}

function getSortOptions() {
    return [
        'newest' => 'Newest first',
        'oldest' => 'Oldest first',
        'az'     => 'Title A–Z',
        'recent' => 'Recently added',
    ];
}

function getAdminPerPageOptions() {
    return [
        '10'  => '10 per page',
        '20'  => '20 per page',
        '50'  => '50 per page',
        '100' => '100 per page',
        'all' => 'All records',
    ];
}

function getPeriodList() {
    return [
        'before-1900' => ['label' => 'Before 1900', 'min' => 0,    'max' => 1899],
        '1900-1945'   => ['label' => '1900–1945',    'min' => 1900, 'max' => 1945],
        '1946-1969'   => ['label' => '1946–1969',    'min' => 1946, 'max' => 1969],
        '1970-1999'   => ['label' => '1970–1999',    'min' => 1970, 'max' => 1999],
        '2000-present'=> ['label' => '2000–Present', 'min' => 2000, 'max' => 9999],
    ];
}

/* =========================================================
   Querying archives (all values bound via prepared statements)
   ========================================================= */

function archiveOrderBy($sort) {
    $map = [
        'newest' => 'k.tahun_perolehan DESC, k.judul_koleksi ASC',
        'oldest' => 'k.tahun_perolehan ASC, k.judul_koleksi ASC',
        'az'     => 'k.judul_koleksi ASC',
        'recent' => 'k.tanggal_masuk DESC, k.id_koleksi DESC',
    ];
    return $map[$sort] ?? $map['newest'];
}

/** Build the WHERE clause + bound values for the given filters. */
function buildArchiveWhere(array $params) {
    $where = [];
    $bind  = [];

    if (!empty($params['keyword'])) {
        $kw = '%' . $params['keyword'] . '%';
        $where[] = '(k.nomor_inventaris LIKE ? OR k.judul_koleksi LIKE ? OR k.deskripsi LIKE ? OR k.pencipta LIKE ? OR tm.nama_tema LIKE ? OR kt.nama_kategori LIKE ? OR CAST(k.tahun_perolehan AS CHAR) LIKE ?)';
        array_push($bind, $kw, $kw, $kw, $kw, $kw, $kw, $kw);
    }
    if (!empty($params['theme'])) {
        $where[] = 'tm.nama_tema = ?';
        $bind[]  = $params['theme'];
    }
    if (!empty($params['category'])) {
        $where[] = 'kt.nama_kategori = ?';
        $bind[]  = $params['category'];
    }
    if (!empty($params['year'])) {
        $where[] = 'k.tahun_perolehan = ?';
        $bind[]  = (int) $params['year'];
    }
    if (!empty($params['year_min'])) {
        $where[] = 'k.tahun_perolehan >= ?';
        $bind[]  = (int) $params['year_min'];
    }
    if (!empty($params['year_max'])) {
        $where[] = 'k.tahun_perolehan <= ?';
        $bind[]  = (int) $params['year_max'];
    }

    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $bind];
}

/** Fetch every matching record (no pagination). */
function fetchArchives(array $params = [], $sort = 'newest') {
    $pdo = getDbConnection();
    list($whereSql, $bind) = buildArchiveWhere($params);
    $stmt = $pdo->prepare('SELECT ' . ARCHIVE_COLUMNS . ' FROM ' . ARCHIVE_FROM . $whereSql . ' ORDER BY ' . archiveOrderBy($sort));
    $stmt->execute($bind);
    return $stmt->fetchAll();
}

/**
 * Fetch archives prioritised for a member's collection interests.
 * Interleaves across each selected interest category so all chosen categories
 * appear right at the top of the homepage feed & collage, then fills remaining
 * slots with recent records.
 */
function fetchPersonalizedArchives(array $interests, $limit = 6) {
    $limit = max(1, (int) $limit);
    $valid = array_values(array_unique(array_intersect($interests, getCategoryList())));
    if (empty($valid)) {
        return array_slice(fetchArchives([], 'recent'), 0, $limit);
    }

    $pdo = getDbConnection();
    $buckets = [];
    $stmt = $pdo->prepare(
        'SELECT ' . ARCHIVE_COLUMNS . ' FROM ' . ARCHIVE_FROM . '
         WHERE kt.nama_kategori = ?
         ORDER BY k.tahun_perolehan DESC, k.id_koleksi DESC
         LIMIT ' . $limit
    );
    foreach ($valid as $cat) {
        $stmt->execute([$cat]);
        $buckets[] = $stmt->fetchAll();
    }

    $picked = [];
    $seenIds = [];
    $round = 0;
    while (count($picked) < $limit) {
        $addedInRound = false;
        foreach ($buckets as $rows) {
            if (!isset($rows[$round])) continue;
            $row = $rows[$round];
            $id = (int) $row['id'];
            if (!isset($seenIds[$id])) {
                $seenIds[$id] = true;
                $picked[] = $row;
                $addedInRound = true;
                if (count($picked) >= $limit) break 2;
            }
        }
        if (!$addedInRound) break;
        $round++;
    }

    if (count($picked) < $limit) {
        foreach (fetchArchives([], 'recent') as $row) {
            $id = (int) $row['id'];
            if (!isset($seenIds[$id])) {
                $seenIds[$id] = true;
                $picked[] = $row;
                if (count($picked) >= $limit) break;
            }
        }
    }

    return $picked;
}

/** Fetch one page of matching records plus paging info. Pass $perPage = 'all' for all records. */
function fetchArchivesPage(array $params, $page, $perPage, $sort = 'newest') {
    $pdo = getDbConnection();
    list($whereSql, $bind) = buildArchiveWhere($params);

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM ' . ARCHIVE_FROM . $whereSql);
    $countStmt->execute($bind);
    $total = (int) $countStmt->fetchColumn();

    if ($perPage === 'all') {
        $perPage = max(1, $total);
        $pages   = 1;
        $page    = 1;
        $sql     = 'SELECT ' . ARCHIVE_COLUMNS . ' FROM ' . ARCHIVE_FROM . $whereSql . ' ORDER BY ' . archiveOrderBy($sort);
    } else {
        $perPage = max(1, (int) $perPage);
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = min(max(1, (int) $page), $pages);
        $offset  = ($page - 1) * $perPage;

        // LIMIT/OFFSET are integers cast above, so direct interpolation is safe
        // (native prepared statements cannot bind them as strings).
        $sql = 'SELECT ' . ARCHIVE_COLUMNS . ' FROM ' . ARCHIVE_FROM . $whereSql . ' ORDER BY ' . archiveOrderBy($sort)
             . ' LIMIT ' . $perPage . ' OFFSET ' . $offset;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);

    return [
        'rows'    => $stmt->fetchAll(),
        'total'   => $total,
        'page'    => $page,
        'pages'   => $pages,
        'perPage' => $perPage,
    ];
}

function fetchArchiveByArchiveId($archiveId) {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT ' . ARCHIVE_COLUMNS . ' FROM ' . ARCHIVE_FROM . ' WHERE k.nomor_inventaris = ? LIMIT 1');
    $stmt->execute([$archiveId]);
    return $stmt->fetch();
}

/** Records that share a theme or category with $archive (theme match ranks first). */
function fetchRelatedArchives(array $archive, $limit = 3) {
    $pdo   = getDbConnection();
    $limit = max(1, (int) $limit);
    $stmt  = $pdo->prepare(
        'SELECT ' . ARCHIVE_COLUMNS . ' FROM ' . ARCHIVE_FROM . '
         WHERE k.nomor_inventaris <> ? AND (tm.nama_tema = ? OR kt.nama_kategori = ?)
         ORDER BY (tm.nama_tema = ?) DESC, ABS(k.tahun_perolehan - ?) ASC
         LIMIT ' . $limit
    );
    $stmt->execute([$archive['archive_id'], $archive['theme'], $archive['category'], $archive['theme'], (int) $archive['year']]);
    return $stmt->fetchAll();
}

function fetchArchiveCounts() {
    $pdo = getDbConnection();
    $counts = ['total' => 0, 'Document' => 0, 'Photograph' => 0, 'Poster' => 0, 'Audiovisual' => 0, 'Digital Record' => 0];
    $counts['total'] = (int) $pdo->query('SELECT COUNT(*) FROM koleksi_arsip')->fetchColumn();
    $stmt = $pdo->query('SELECT kt.nama_kategori AS category, COUNT(k.id_koleksi) AS c
                         FROM kategori kt LEFT JOIN koleksi_arsip k ON k.id_kategori = kt.id_kategori
                         GROUP BY kt.id_kategori, kt.nama_kategori');
    foreach ($stmt->fetchAll() as $row) {
        $counts[$row['category']] = (int) $row['c'];
    }
    return $counts;
}

/** Headline numbers + per-theme counts for the homepage. */
function fetchArchiveStats() {
    $pdo = getDbConnection();
    $row = $pdo->query(
        'SELECT COUNT(*) AS total, COUNT(DISTINCT id_kategori) AS categories,
                COUNT(DISTINCT id_tema) AS themes, MIN(tahun_perolehan) AS min_year, MAX(tahun_perolehan) AS max_year
         FROM koleksi_arsip'
    )->fetch();

    $byTheme = [];
    foreach ($pdo->query('SELECT tm.nama_tema AS theme, COUNT(k.id_koleksi) AS c
                          FROM tema tm JOIN koleksi_arsip k ON k.id_tema = tm.id_tema
                          GROUP BY tm.id_tema, tm.nama_tema')->fetchAll() as $r) {
        $byTheme[$r['theme']] = (int) $r['c'];
    }

    return [
        'total'      => (int) ($row['total'] ?? 0),
        'categories' => (int) ($row['categories'] ?? 0),
        'themes'     => (int) ($row['themes'] ?? 0),
        'min_year'   => (int) ($row['min_year'] ?? 0),
        'max_year'   => (int) ($row['max_year'] ?? 0),
        'by_theme'   => $byTheme,
    ];
}

/** Suggest the next free "AV-###" id for the add form. */
function suggestNextArchiveId() {
    $pdo = getDbConnection();
    $max = 0;
    $stmt = $pdo->query("SELECT nomor_inventaris FROM koleksi_arsip WHERE nomor_inventaris LIKE 'AV-%'");
    foreach ($stmt->fetchAll() as $row) {
        if (!preg_match('/^AV-([0-9]+)$/', $row['nomor_inventaris'], $m)) continue;
        $n = (int) $m[1];
        if ($n > $max) $max = $n;
    }
    return 'AV-' . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
}

/* =========================================================
   Writes for koleksi_arsip (category/theme resolved by name)
   ========================================================= */

function archiveIdExists($archiveId) {
    $stmt = getDbConnection()->prepare('SELECT COUNT(*) FROM koleksi_arsip WHERE nomor_inventaris = ?');
    $stmt->execute([$archiveId]);
    return (int) $stmt->fetchColumn() > 0;
}

function insertArchive(array $f, $image) {
    $stmt = getDbConnection()->prepare(
        'INSERT INTO koleksi_arsip
            (nomor_inventaris, judul_koleksi, tahun_perolehan, id_kategori, id_tema, pencipta, deskripsi, lokasi,
             status_akses, ketersediaan_digital, gambar)
         VALUES (?, ?, ?, (SELECT id_kategori FROM kategori WHERE nama_kategori = ?),
                 (SELECT id_tema FROM tema WHERE nama_tema = ?), ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $f['archive_id'], $f['title'], (int) $f['year'], $f['category'], $f['theme'],
        $f['creator'], $f['description'], $f['location'], $f['access_status'], $f['digital_availability'], $image,
    ]);
}

function updateArchive($originalId, array $f, $image) {
    $stmt = getDbConnection()->prepare(
        'UPDATE koleksi_arsip SET
            nomor_inventaris = ?, judul_koleksi = ?, tahun_perolehan = ?,
            id_kategori = (SELECT id_kategori FROM kategori WHERE nama_kategori = ?),
            id_tema = (SELECT id_tema FROM tema WHERE nama_tema = ?),
            pencipta = ?, deskripsi = ?, lokasi = ?, status_akses = ?, ketersediaan_digital = ?, gambar = ?
         WHERE nomor_inventaris = ?'
    );
    $stmt->execute([
        $f['archive_id'], $f['title'], (int) $f['year'], $f['category'], $f['theme'],
        $f['creator'], $f['description'], $f['location'], $f['access_status'], $f['digital_availability'], $image,
        $originalId,
    ]);
}

/** Returns false when the record is still referenced by a loan (foreign key). */
function deleteArchive($archiveId) {
    try {
        $stmt = getDbConnection()->prepare('DELETE FROM koleksi_arsip WHERE nomor_inventaris = ?');
        $stmt->execute([$archiveId]);
        return true;
    } catch (PDOException $ex) {
        return false;
    }
}

