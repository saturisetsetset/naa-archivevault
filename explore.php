<?php
require_once __DIR__ . '/service/functions.php';
require_once __DIR__ . '/layout/archive-card.php';

$pageTitle = 'Explore Collections — NAA ArchiveVault by Faa';
$activeNav = 'explore';

if (!isMemberLoggedIn()) {
    include __DIR__ . '/layout/header.php';
    echo renderLockedArchivePage(
        'Akses Explore Terkunci',
        'Login sebagai member untuk menjelajahi arsip',
        'Fitur Explore berdasarkan tema, kategori, dan periode waktu hanya dapat digunakan setelah kamu login sebagai member.',
        'explore.php'
    );
    include __DIR__ . '/layout/footer.php';
    exit;
}

$themes     = getThemeList();
$categories = getCategoryList();
$periods    = getPeriodList();

$selectedTheme    = trim($_GET['theme'] ?? '');
$selectedCategory = trim($_GET['category'] ?? '');
$selectedPeriod   = trim($_GET['period'] ?? '');
if ($selectedTheme !== '' && !in_array($selectedTheme, $themes, true))         $selectedTheme = '';
if ($selectedCategory !== '' && !in_array($selectedCategory, $categories, true)) $selectedCategory = '';
if ($selectedPeriod !== '' && !isset($periods[$selectedPeriod]))                $selectedPeriod = '';
$page = max(1, (int) ($_GET['page'] ?? 1));

$hasSelection = ($selectedTheme !== '' || $selectedCategory !== '' || $selectedPeriod !== '');

$hasFullAccess = hasFullArchiveAccess();
$memberInterests = isMemberLoggedIn() ? fetchMemberInterests(currentMemberId()) : [];
$result = null;
if ($hasSelection) {
    $queryParams = [];
    if ($selectedTheme !== '')    $queryParams['theme'] = $selectedTheme;
    if ($selectedCategory !== '') $queryParams['category'] = $selectedCategory;
    if ($selectedPeriod !== '') {
        $queryParams['year_min'] = $periods[$selectedPeriod]['min'];
        $queryParams['year_max'] = $periods[$selectedPeriod]['max'];
    }
    $result = fetchArchivesPage($queryParams, $hasFullAccess ? $page : 1, $hasFullAccess ? PER_PAGE_PUBLIC : 3, 'newest');
}

/** Helper to build an explore link that keeps other active facets. */
function exploreLink($theme, $category, $period) {
    $params = [];
    if ($theme !== '')    $params['theme'] = $theme;
    if ($category !== '') $params['category'] = $category;
    if ($period !== '')   $params['period'] = $period;
    return 'explore.php' . ($params ? '?' . http_build_query($params) : '');
}

include __DIR__ . '/layout/header.php';
?>

<section class="page-intro">
    <div class="container">
        <p class="eyebrow anim" style="--d: 0">Discover, don't just search</p>
        <h1 class="anim" style="--d: 60">Explore collections</h1>
        <p class="lead anim" style="--d: 120">
            Browse archival records by theme, category or time period. Combine facets — for example
            Social Life, Photographs and 1946–1969 — to narrow in on records that interest you.
        </p>
    </div>
</section>

<section class="section section-top-tight">
    <div class="container">
        <div class="facet-block" data-reveal>
            <h2 class="facet-heading">Theme</h2>
            <div class="chip-cloud chip-cloud-lg">
                <?php foreach ($themes as $t): ?>
                <a class="chip chip-lg <?= $selectedTheme === $t ? 'is-active' : '' ?>"
                   href="<?= e(exploreLink($selectedTheme === $t ? '' : $t, $selectedCategory, $selectedPeriod)) ?>"><?= e($t) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="facet-block" data-reveal style="--i: 1">
            <h2 class="facet-heading">Category</h2>
            <div class="chip-cloud chip-cloud-lg">
                <?php foreach ($categories as $c): ?>
                <a class="chip chip-lg <?= $selectedCategory === $c ? 'is-active' : '' ?>"
                   href="<?= e(exploreLink($selectedTheme, $selectedCategory === $c ? '' : $c, $selectedPeriod)) ?>"><?= e($c) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="facet-block" data-reveal style="--i: 2">
            <h2 class="facet-heading">Period</h2>
            <div class="chip-cloud chip-cloud-lg">
                <?php foreach ($periods as $key => $p): ?>
                <a class="chip chip-lg <?= $selectedPeriod === $key ? 'is-active' : '' ?>"
                   href="<?= e(exploreLink($selectedTheme, $selectedCategory, $selectedPeriod === $key ? '' : $key)) ?>"><?= e($p['label']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($hasSelection): ?>
        <div class="active-filters active-filters-bar">
            <span class="active-label">Active facets</span>
            <?php if ($selectedTheme !== ''): ?><span class="chip chip-solid"><?= e($selectedTheme) ?></span><?php endif; ?>
            <?php if ($selectedCategory !== ''): ?><span class="chip chip-solid"><?= e($selectedCategory) ?></span><?php endif; ?>
            <?php if ($selectedPeriod !== ''): ?><span class="chip chip-solid"><?= e($periods[$selectedPeriod]['label']) ?></span><?php endif; ?>
            <a class="link-arrow" href="explore.php">Clear all</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-top-tight" id="results">
    <div class="container">
        <?php if (!$hasSelection): ?>
            <div class="empty-state">
                <p class="empty-title">Pick a facet to begin</p>
                <p>Select a theme, category, or period above to see matching archive records.</p>
            </div>
        <?php else: ?>
            <h2 class="results-count">
                <?php if (!$hasFullAccess && $result['total'] > count($result['rows'])): ?>
                    Showing <?= count($result['rows']) ?> of <?= (int) $result['total'] ?> matching archives (Preview)
                <?php else: ?>
                    <?= (int) $result['total'] ?> archive<?= $result['total'] === 1 ? '' : 's' ?> found
                <?php endif; ?>
            </h2>

            <?php if (empty($result['rows'])): ?>
                <div class="empty-state">
                    <p class="empty-title">No archives found</p>
                    <p>Try removing one of the facets, or explore a different combination.</p>
                    <a class="btn btn-outline" href="explore.php">Clear all facets</a>
                </div>
            <?php else: ?>
                <div class="archive-grid">
                    <?php foreach ($result['rows'] as $i => $a): ?>
                        <?= renderArchiveCard($a, '', $i, $memberInterests) ?>
                    <?php endforeach; ?>
                </div>
                <?php if ($hasFullAccess): ?>
                    <?= renderPagination($result['page'], $result['pages'], [
                        'theme' => $selectedTheme, 'category' => $selectedCategory, 'period' => $selectedPeriod,
                    ]) ?>
                <?php else: ?>
                    <?= renderMembershipLock(
                        'Sign in to explore all ' . (int) $result['total'] . ' matching archives',
                        'Guest explore is limited to 3 preview items per search. Join ArchiveVault membership or sign in to view every matching record.',
                        exploreLink($selectedTheme, $selectedCategory, $selectedPeriod)
                    ) ?>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
