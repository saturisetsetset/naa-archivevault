<?php
require_once __DIR__ . '/service/auth.php';
requireAdminLogin();
require_once __DIR__ . '/service/functions.php';

$archiveId = trim($_GET['id'] ?? $_POST['id'] ?? '');
$archive = $archiveId !== '' ? fetchArchiveByArchiveId($archiveId) : false;

if (!$archive) {
    header('Location: admin-archives.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Your session expired. Please reload the page and try again.';
    } else {
        if (deleteArchive($archiveId)) {
            // Also remove the admin-uploaded image file (bundled samples are never deleted).
            deleteUploadedImage((string) $archive['image']);
            header('Location: admin-archives.php?msg=deleted');
            exit;
        }
        $error = 'This archive is part of a loan record and cannot be deleted. Remove the loan first.';
    }
}

$pageTitle = 'Delete Archive — ArchiveVault Admin';
$activeAdminNav = 'archives';

include __DIR__ . '/layout/admin-header.php';
?>

<header class="admin-topbar">
    <div>
        <h1>Delete archive</h1>
        <p>This action cannot be undone.</p>
    </div>
</header>

<section class="admin-content">
    <div class="admin-panel confirm-panel">
        <?php if ($error !== ''): ?>
        <p class="form-error-box" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <p class="confirm-question">Are you sure you want to delete this archive?</p>

        <div class="confirm-record">
            <img class="confirm-thumb" src="<?= e(archiveImagePath($archive['image'])) ?>" alt="">
            <div>
                <p class="mono cell-sub"><?= e($archive['archive_id']) ?></p>
                <p class="confirm-record-title"><?= e($archive['title']) ?></p>
                <p class="cell-sub"><?= e($archive['category']) ?> &middot; <?= e($archive['theme']) ?> &middot; <?= e($archive['year']) ?></p>
            </div>
        </div>

        <form method="post" action="admin-delete.php" class="confirm-actions">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= e($archiveId) ?>">
            <a class="btn btn-outline" href="admin-archives.php">Cancel</a>
            <button type="submit" class="btn btn-danger">Yes, delete</button>
        </form>
    </div>
</section>

<?php include __DIR__ . '/layout/admin-footer.php'; ?>
