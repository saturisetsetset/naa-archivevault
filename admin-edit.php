<?php
require_once __DIR__ . '/service/auth.php';
requireAdminLogin();
require_once __DIR__ . '/service/functions.php';
require_once __DIR__ . '/layout/admin-form.php';

$pageTitle = 'Edit Archive — ArchiveVault Admin';
$activeAdminNav = 'archives';

$originalId = trim($_GET['id'] ?? $_POST['original_archive_id'] ?? '');
$existing = $originalId !== '' ? fetchArchiveByArchiveId($originalId) : false;

if (!$existing) {
    header('Location: admin-archives.php');
    exit;
}

$errors = [];
$form = [];
foreach (archiveFormFields() as $key) {
    $form[$key] = (string) ($existing[$key] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = collectArchiveForm($form);

    if (!verifyCsrf()) {
        $errors[] = 'Your session expired. Please reload the page and try again.';
    }
    if (empty($errors)) {
        $errors = validateArchiveForm($form);
    }

    if (empty($errors) && $form['archive_id'] !== $originalId) {
        if (archiveIdExists($form['archive_id'])) {
            $errors[] = 'Another archive already uses this Archive ID.';
        }
    }

    $imageName  = (string) $existing['image'];
    $newUpload  = null;
    if (empty($errors)) {
        $upload = processImageUpload('image');
        if ($upload['error'] !== null) {
            $errors[] = $upload['error'];
        } elseif ($upload['name'] !== null) {
            $newUpload = $upload['name'];
            $imageName = $newUpload;
        } elseif (($_POST['remove_image'] ?? '0') === '1') {
            $imageName = '';
        }
    }

    if (empty($errors)) {
        try {
            updateArchive($originalId, $form, $imageName);
        } catch (PDOException $ex) {
            deleteUploadedImage($newUpload);
            $errors[] = 'The record could not be updated. Please check the values and try again.';
        }

        if (empty($errors)) {
            // The old admin-uploaded file is no longer referenced: remove it.
            if ($imageName !== (string) $existing['image']) {
                deleteUploadedImage((string) $existing['image']);
            }
            header('Location: admin-archives.php?msg=updated');
            exit;
        }
    }

    if (!empty($errors) && !empty($_FILES['image']['name'])) {
        $errors[] = 'For security, browsers do not keep the selected image after an error — please choose it again.';
    }
}

include __DIR__ . '/layout/admin-header.php';
?>

<header class="admin-topbar">
    <div>
        <h1>Edit archive</h1>
        <p>Update the record <span class="mono"><?= e($originalId) ?></span>.</p>
    </div>
    <a class="btn btn-ghost" href="archive-detail.php?id=<?= urlencode($originalId) ?>" target="_blank" rel="noopener">View public page</a>
</header>

<section class="admin-content">
    <div class="admin-panel admin-form-panel">

        <?php if (!empty($errors)): ?>
        <div class="form-error-box" role="alert">
            <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <?php renderArchiveForm($form, 'admin-edit.php', 'Save changes', $originalId, (string) $existing['image']); ?>
    </div>
</section>

<?php include __DIR__ . '/layout/admin-footer.php'; ?>
