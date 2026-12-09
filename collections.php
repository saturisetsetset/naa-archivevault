<?php
require_once __DIR__ . '/service/functions.php';
require_once __DIR__ . '/layout/archive-card.php';

$pageTitle = 'Collections — NAA ArchiveVault by Faa';
$activeNav = 'collections';

if (!isMemberLoggedIn()) {
    include __DIR__ . '/layout/header.php';
    echo renderLockedArchivePage(
        'Akses Koleksi Terkunci',
        'Login sebagai member untuk melihat seluruh koleksi',
        'Koleksi arsip (100 catatan sejarah, dokumen, foto, poster, audiovisual, dan arsip digital) hanya terbuka bagi member yang sudah login.',
        'collections.php'
    );
    include __DIR__ . '/layout/footer.php';
    exit;
}

$themes     = getThemeList();
$categories = getCategoryList();
$sortOpts   = getSortOptions();

$selectedTheme    = trim($_GET['theme'] ?? '');
$selectedCategory = trim($_GET['category'] ?? '');
$yearFrom = trim($_GET['year_from'] ?? '');
$yearTo   = trim($_GET['year_to'] ?? '');
$sort     = trim($_GET['sort'] ?? 'newest');
if (!isset($sortOpts[$sort])) $sort = 'newest';
$page = max(1, (int) ($_GET['page'] ?? 1));

$queryParams = [];
if ($selectedTheme !== '')    $queryParams['theme'] = $selectedTheme;
if ($selectedCategory !== '') $queryParams['category'] = $selectedCategory;
if ($yearFrom !== '' && ctype_digit($yearFrom)) $queryParams['year_min'] = (int) $yearFrom;
if ($yearTo !== '' && ctype_digit($yearTo))     $queryParams['year_max'] = (int) $yearTo;

$hasFullAccess = hasFullArchiveAccess();
$previewLimit  = 6;
$memberInterests = isMemberLoggedIn() ? fetchMemberInterests(currentMemberId()) : [];

$result  = fetchArchivesPage($queryParams, $hasFullAccess ? $page : 1, $hasFullAccess ? PER_PAGE_PUBLIC : $previewLimit, $sort);
$results = $result['rows'];
$isPreviewLocked = !$hasFullAccess && ($result['total'] > $previewLimit || $page > 1 || $result['total'] > 0);

$keepParams = [
    'theme' => $selectedTheme, 'category' => $selectedCategory,
    'year_from' => $yearFrom, 'year_to' => $yearTo,
    'sort' => $sort === 'newest' ? '' : $sort,
];
$hasFilters = ($selectedTheme !== '' || $selectedCategory !== '' || $yearFrom !== '' || $yearTo !== '');

include __DIR__ . '/layout/header.php';
?>

<section class="page-intro">
    <div class="container">
        <p class="eyebrow anim" style="--d: 0">Full catalogue</p>
        <h1 class="anim" style="--d: 60">Archive collections</h1>
        <p class="lead anim" style="--d: 120">Browse every archival record in this prototype catalogue, or narrow the list using the filters.</p>
    </div>
</section>

<section class="section section-top-tight">
    <div class="container collections-grid">

        <aside class="filter-panel" aria-label="Filter archives">
            <form method="get" action="collections.php">
                <h2 class="filter-title">Filters</h2>

                <div class="field">
                    <label for="filterTheme">Theme</label>
                    <select id="filterTheme" name="theme">
                        <option value="">All themes</option>
                        <?php foreach ($themes as $t): ?>
                        <option value="<?= e($t) ?>" <?= $selectedTheme === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="filterCategory">Category</label>
                    <select id="filterCategory" name="category">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= e($c) ?>" <?= $selectedCategory === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="filterYearFrom">Year range</label>
                    <div class="range-inputs">
                        <input type="number" id="filterYearFrom" name="year_from" placeholder="From" value="<?= e($yearFrom) ?>" min="1700" max="2100">
                        <span aria-hidden="true">–</span>
                        <input type="number" id="filterYearTo" name="year_to" placeholder="To" value="<?= e($yearTo) ?>" min="1700" max="2100">
                    </div>
                </div>

                <div class="field">
                    <label for="filterSort">Sort by</label>
                    <select id="filterSort" name="sort">
                        <?php foreach ($sortOpts as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Apply filters</button>
                <?php if ($hasFilters || $sort !== 'newest'): ?>
                <a href="collections.php" class="btn btn-ghost btn-block">Reset filters</a>
                <?php endif; ?>
            </form>
        </aside>

        <div class="results-column">
            <div class="results-head">
                <h2 class="results-count">
                    <?php if (!$hasFullAccess && $result['total'] > count($results)): ?>
                        Showing <?= count($results) ?> of <?= (int) $result['total'] ?> archives (Preview)
                    <?php else: ?>
                        <?= (int) $result['total'] ?> archive<?= $result['total'] === 1 ? '' : 's' ?> found
                    <?php endif; ?>
                </h2>
                <?php if ($hasFilters): ?>
                <div class="active-filters">
                    <?php if ($selectedTheme !== ''): ?><span class="chip chip-solid"><?= e($selectedTheme) ?></span><?php endif; ?>
                    <?php if ($selectedCategory !== ''): ?><span class="chip chip-solid"><?= e($selectedCategory) ?></span><?php endif; ?>
                    <?php if ($yearFrom !== '' || $yearTo !== ''): ?><span class="chip chip-solid"><?= e($yearFrom !== '' ? $yearFrom : '…') ?> – <?= e($yearTo !== '' ? $yearTo : '…') ?></span><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if (empty($results)): ?>
                <div class="empty-state">
                    <p class="empty-title">No archives found</p>
                    <p>Try a different combination of filters, or explore another theme.</p>
                    <a class="btn btn-outline" href="collections.php">Clear filters</a>
                </div>
            <?php else: ?>
                <div class="archive-grid">
                    <?php foreach ($results as $i => $a): ?>
                        <?= renderArchiveCard($a, '', $i, $memberInterests) ?>
                    <?php endforeach; ?>
                </div>
                <?php if ($hasFullAccess): ?>
                    <?= renderPagination($result['page'], $result['pages'], $keepParams) ?>
                <?php else: ?>
                    <?= renderMembershipLock(
                        'Full collection database is locked',
                        'You are viewing a limited guest preview (' . count($results) . ' of ' . (int) $result['total'] . ' matching records). Join membership or sign in as a member to browse all pages and open full archival records.',
                        'collections.php'
                    ) ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
