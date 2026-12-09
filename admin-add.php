<?php
require_once __DIR__ . '/service/auth.php';
requireAdminLogin();
require_once __DIR__ . '/service/functions.php';
require_once __DIR__ . '/layout/admin-form.php';

$pageTitle = 'Add Archive — ArchiveVault Admin';
$activeAdminNav = 'add';

$errors = [];
$defaults = [
    'archive_id' => suggestNextArchiveId(), 'title' => '', 'category' => '', 'theme' => '', 'year' => '',
    'creator' => '', 'description' => '', 'location' => '', 'access_status' => 'Open',
    'digital_availability' => 'Access Information Required',
];
$form = $defaults;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = collectArchiveForm($defaults);

    if (!verifyCsrf()) {
        $errors[] = 'Your session expired. Please reload the page and try again.';
    }
    if (empty($errors)) {
        $errors = validateArchiveForm($form);
    }

    if (empty($errors)) {
        if (archiveIdExists($form['archive_id'])) {
            $errors[] = 'An archive with this Archive ID already exists.';
        }
    }

    $newImage = '';
    if (empty($errors)) {
        $upload = processImageUpload('image');
        if ($upload['error'] !== null) {
            $errors[] = $upload['error'];
        } elseif ($upload['name'] !== null) {
            $newImage = $upload['name'];
        }
    }

    if (empty($errors)) {
        try {
            insertArchive($form, $newImage);
        } catch (PDOException $ex) {
            deleteUploadedImage($newImage);
            $errors[] = 'The record could not be saved. Please check the values and try again.';
        }

        if (empty($errors)) {
            header('Location: admin-archives.php?msg=added');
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
        <h1>Add archive</h1>
        <p>Create a new archival record with its original image.</p>
    </div>
</header>

<section class="admin-content">
    <div class="admin-panel admin-form-panel">

        <?php if (!empty($errors)): ?>
        <div class="form-error-box" role="alert">
            <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <?php renderArchiveForm($form, 'admin-add.php', 'Add archive'); ?>
    </div>
</section>

<?php include __DIR__ . '/layout/admin-footer.php'; ?>
