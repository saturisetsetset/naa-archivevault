<?php
require_once __DIR__ . '/service/auth.php';
requireAdminLogin();
require_once __DIR__ . '/service/functions.php';

$pageTitle = 'Archive Data — ArchiveVault Admin';
$activeAdminNav = 'archives';

$keyword = trim($_GET['q'] ?? '');
$sortOpts = getSortOptions();
$sort = trim($_GET['sort'] ?? 'recent');
if (!isset($sortOpts[$sort])) $sort = 'recent';
$perPageOpts = getAdminPerPageOptions();
$perPage = trim((string) ($_GET['per_page'] ?? (string) PER_PAGE_ADMIN));
if (!isset($perPageOpts[$perPage])) $perPage = (string) PER_PAGE_ADMIN;
$perPageArg = $perPage === 'all' ? 'all' : (int) $perPage;
$page = max(1, (int) ($_GET['page'] ?? 1));

$result  = fetchArchivesPage($keyword !== '' ? ['keyword' => $keyword] : [], $page, $perPageArg, $sort);
$records = $result['rows'];

$notices = [
    'added'   => 'Archive successfully added.',
    'updated' => 'Archive successfully updated.',
    'deleted' => 'Archive successfully deleted.',
];
$notice = $notices[$_GET['msg'] ?? ''] ?? '';

include __DIR__ . '/layout/admin-header.php';
?>

<header class="admin-topbar">
    <div>
        <h1>Archive data</h1>
        <p>View, search, edit and delete archive records.</p>
    </div>
    <a class="btn btn-primary" href="admin-add.php">+ Add archive</a>
</header>

<section class="admin-content">

    <?php if ($notice !== ''): ?>
    <p class="notice-success" role="status">
        <span class="notice-check" aria-hidden="true">&#10003;</span> <?= e($notice) ?>
    </p>
    <?php endif; ?>

    <div class="admin-panel">
        <form method="get" action="admin-archives.php" class="admin-search-form" id="admin-search">
            <label for="adminSearch" class="sr-only">Search by ID, title, category, theme, year or creator</label>
            <input type="search" id="adminSearch" name="q" placeholder="Search by ID, title, category, theme, year or creator…" value="<?= e($keyword) ?>">
            <label for="adminSort" class="sr-only">Sort</label>
            <select id="adminSort" name="sort" data-autosubmit>
                <?php foreach ($sortOpts as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="adminPerPage" class="sr-only">Records per page</label>
            <select id="adminPerPage" name="per_page" data-autosubmit>
                <?php foreach ($perPageOpts as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $perPage === (string) $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($keyword !== ''): ?>
            <a class="btn btn-ghost" href="admin-archives.php<?= e(buildQuery(['sort' => $sort === 'recent' ? '' : $sort, 'per_page' => $perPage === (string) PER_PAGE_ADMIN ? '' : $perPage])) ?>">Clear</a>
            <?php endif; ?>
        </form>

        <?php
        $totalRecords = (int) $result['total'];
        $showStart = $totalRecords > 0 ? (($result['page'] - 1) * $result['perPage'] + 1) : 0;
        $showEnd   = $totalRecords > 0 ? ($showStart + count($records) - 1) : 0;
        ?>
        <p class="results-count-small">
            <?php if ($totalRecords === 0): ?>
                0 records<?= $keyword !== '' ? ' for “' . e($keyword) . '”' : '' ?>
            <?php else: ?>
                Showing <?= $showStart ?>–<?= $showEnd ?> of <?= $totalRecords ?> record<?= $totalRecords === 1 ? '' : 's' ?><?= $keyword !== '' ? ' for “' . e($keyword) . '”' : '' ?><?php if ($result['pages'] > 1): ?> &middot; Page <?= (int) $result['page'] ?> of <?= (int) $result['pages'] ?><?php endif; ?>
            <?php endif; ?>
        </p>

        <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Record</th><th>Category</th><th>Theme</th><th>Year</th><th>Creator</th><th>Digital availability</th><th class="th-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)): ?>
                <tr><td colspan="7" class="table-empty">No archives found. Try another keyword.</td></tr>
                <?php else: foreach ($records as $a): ?>
                <tr>
                    <td>
                        <div class="cell-record">
                            <img class="cell-thumb" src="<?= e(archiveImagePath($a['image'])) ?>" alt="" loading="lazy">
                            <div>
                                <p class="cell-title"><?= e($a['title']) ?></p>
                                <p class="cell-sub mono"><?= e($a['archive_id']) ?></p>
                            </div>
                        </div>
                    </td>
                    <td><?= e($a['category']) ?></td>
                    <td><?= e($a['theme']) ?></td>
                    <td><?= e($a['year']) ?></td>
                    <td><?= e($a['creator']) ?></td>
                    <td><?= digitalAvailabilityBadge($a['digital_availability']) ?></td>
                    <td class="table-actions">
                        <a class="btn btn-ghost btn-xs" href="archive-detail.php?id=<?= urlencode($a['archive_id']) ?>" target="_blank" rel="noopener">View</a>
                        <a class="btn btn-ghost btn-xs" href="admin-edit.php?id=<?= urlencode($a['archive_id']) ?>">Edit</a>
                        <a class="btn btn-ghost btn-xs action-delete" href="admin-delete.php?id=<?= urlencode($a['archive_id']) ?>">Delete</a>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>

        <?= renderPagination($result['page'], $result['pages'], [
            'q'        => $keyword,
            'sort'     => $sort === 'recent' ? '' : $sort,
            'per_page' => $perPage === (string) PER_PAGE_ADMIN ? '' : $perPage,
        ]) ?>
    </div>
</section>

<?php include __DIR__ . '/layout/admin-footer.php'; ?>
