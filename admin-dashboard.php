<?php
require_once __DIR__ . '/service/auth.php';
requireAdminLogin();
require_once __DIR__ . '/service/functions.php';

$pageTitle = 'Dashboard — ArchiveVault Admin';
$activeAdminNav = 'dashboard';

$counts = fetchArchiveCounts();
$recent = array_slice(fetchArchives([], 'recent'), 0, 5);
$total  = max(1, (int) $counts['total']);

$breakdown = [
    'Document'       => 'Documents',
    'Photograph'     => 'Photographs',
    'Poster'         => 'Posters',
    'Audiovisual'    => 'Audiovisual',
    'Digital Record' => 'Digital records',
];

include __DIR__ . '/layout/admin-header.php';
?>

<header class="admin-topbar">
    <div>
        <h1>Dashboard</h1>
        <p>Overview of the archive catalogue.</p>
    </div>
    <a class="btn btn-primary" href="admin-add.php">+ Add archive</a>
</header>

<section class="admin-content">
    <div class="summary-grid">
        <div class="summary-card summary-card-total surface-dark" data-reveal>
            <p class="summary-value" data-count="<?= (int) $counts['total'] ?>"><?= (int) $counts['total'] ?></p>
            <p class="summary-label">Total archives</p>
        </div>
        <?php $i = 1; foreach ($breakdown as $key => $label): ?>
        <div class="summary-card" data-reveal style="--i: <?= $i++ ?>">
            <p class="summary-value" data-count="<?= (int) $counts[$key] ?>"><?= (int) $counts[$key] ?></p>
            <p class="summary-label"><?= e($label) ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="admin-columns">
        <div class="admin-panel" data-reveal>
            <div class="admin-panel-header">
                <h2>By collection type</h2>
            </div>
            <div class="bars">
                <?php foreach ($breakdown as $key => $label):
                    $ratio = $counts[$key] / $total; ?>
                <div class="bar-row">
                    <span class="bar-label"><?= e($label) ?></span>
                    <span class="bar-track"><span class="bar-fill" style="--w: <?= number_format($ratio, 3, '.', '') ?>"></span></span>
                    <span class="bar-num"><?= (int) $counts[$key] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="admin-panel" data-reveal style="--i: 1">
            <div class="admin-panel-header">
                <h2>Quick actions</h2>
            </div>
            <div class="quick-actions">
                <a class="quick-action" href="admin-add.php"><strong>Add a record</strong><span>Upload an image and describe a new archive.</span></a>
                <a class="quick-action" href="admin-archives.php"><strong>Manage records</strong><span>Search, edit or delete existing archives.</span></a>
                <a class="quick-action" href="admin-members.php"><strong>Members</strong><span>See registered members and their interests.</span></a>
                <a class="quick-action" href="admin-loans.php"><strong>Loans</strong><span>Record and review archive loans.</span></a>
                <a class="quick-action" href="collections.php" target="_blank" rel="noopener"><strong>View public site</strong><span>See how visitors browse the collection.</span></a>
            </div>
        </div>
    </div>

    <div class="admin-panel" data-reveal>
        <div class="admin-panel-header">
            <h2>Recently added</h2>
            <a class="btn btn-outline btn-sm" href="admin-archives.php">View all archive data</a>
        </div>
        <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Record</th><th>Category</th><th>Theme</th><th>Year</th><th>Digital availability</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent)): ?>
                <tr><td colspan="5" class="table-empty">No archive records yet.</td></tr>
                <?php else: foreach ($recent as $a): ?>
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
                    <td><?= digitalAvailabilityBadge($a['digital_availability']) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</section>

<?php include __DIR__ . '/layout/admin-footer.php'; ?>
