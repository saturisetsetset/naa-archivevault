<?php
/**
 * Shared form helpers for admin/add.php and admin/edit.php.
 * Requires functions.php and auth.php to be loaded.
 */

function archiveFormFields() {
    return ['archive_id', 'title', 'category', 'theme', 'year', 'creator', 'location', 'access_status', 'digital_availability', 'description'];
}

/** Read the text fields from POST (trimmed). Missing keys fall back to $defaults. */
function collectArchiveForm(array $defaults = []) {
    $form = [];
    foreach (archiveFormFields() as $key) {
        $form[$key] = isset($_POST[$key]) ? trim((string) $_POST[$key]) : trim((string) ($defaults[$key] ?? ''));
    }
    return $form;
}

/** Server-side validation. Returns a list of error messages (empty = valid). */
function validateArchiveForm(array $form) {
    $errors = [];

    if (!preg_match('/^[A-Za-z0-9_-]{2,20}$/', $form['archive_id'])) {
        $errors[] = 'Archive ID is required (2–20 characters: letters, numbers, dash or underscore).';
    }
    if ($form['title'] === '') {
        $errors[] = 'Title is required.';
    } elseif (mb_strlen($form['title']) > 255) {
        $errors[] = 'Title must be 255 characters or fewer.';
    }
    if (!in_array($form['category'], getCategoryList(), true)) {
        $errors[] = 'Please choose a category.';
    }
    if (!in_array($form['theme'], getThemeList(), true)) {
        $errors[] = 'Please choose a theme.';
    }
    if ($form['year'] === '' || !ctype_digit($form['year']) || (int) $form['year'] < 1700 || (int) $form['year'] > 2100) {
        $errors[] = 'Please enter a valid year between 1700 and 2100.';
    }
    if ($form['creator'] === '') {
        $errors[] = 'Creator is required.';
    } elseif (mb_strlen($form['creator']) > 150) {
        $errors[] = 'Creator must be 150 characters or fewer.';
    }
    if (mb_strlen($form['location']) > 150) {
        $errors[] = 'Location must be 150 characters or fewer.';
    }
    if (!in_array($form['access_status'], getAccessStatusList(), true)) {
        $errors[] = 'Please choose an access status.';
    }
    if (!in_array($form['digital_availability'], getAvailabilityList(), true)) {
        $errors[] = 'Please choose a digital availability status.';
    }
    if (mb_strlen($form['description']) < 10) {
        $errors[] = 'Please write a description of at least 10 characters so the detail page is not empty.';
    }

    return $errors;
}

/** Render the whole add/edit form. */
function renderArchiveForm(array $form, $action, $submitLabel, $originalId = null, $currentImage = '') {
    $currentUrl = ($currentImage !== '' && archiveHasImage($currentImage)) ? archiveImagePath($currentImage) : '';
    ?>
    <form method="post" action="<?= e($action) ?>" class="record-form" enctype="multipart/form-data" novalidate>
        <?= csrfField() ?>
        <?php if ($originalId !== null): ?>
        <input type="hidden" name="original_archive_id" value="<?= e($originalId) ?>">
        <?php endif; ?>
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) UPLOAD_MAX_BYTES ?>">

        <div class="form-section">
            <h2 class="form-section-title">Cover image</h2>
            <p class="form-section-hint">Upload the original file for this record. It becomes the thumbnail and the image shown on the detail page.</p>

            <div class="dropzone" data-dropzone data-current="<?= e($currentUrl) ?>">
                <input type="file" id="image" name="image" class="dropzone-input"
                       accept="image/jpeg,image/png,image/webp,image/gif" aria-label="Upload cover image">
                <div class="dropzone-empty">
                    <span class="dropzone-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0-4 4m4-4 4 4"/><path d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                    </span>
                    <p class="dropzone-title"><strong>Drag &amp; drop</strong> an image here, or <span class="link-underline">browse</span></p>
                    <p class="dropzone-hint">JPG, PNG, WebP or GIF &middot; up to 5 MB</p>
                </div>
                <div class="dropzone-preview" hidden>
                    <img src="" alt="Selected image preview">
                    <div class="dropzone-meta">
                        <p class="dz-name"></p>
                        <p class="dz-size"></p>
                        <div class="dz-actions">
                            <label for="image" class="btn btn-outline btn-sm">Replace</label>
                            <button type="button" class="btn btn-ghost btn-sm dz-remove">Remove</button>
                        </div>
                    </div>
                </div>
            </div>
            <p class="dropzone-error" role="alert" hidden></p>
            <input type="hidden" name="remove_image" id="removeImage" value="0">
        </div>

        <div class="form-section">
            <h2 class="form-section-title">Record details</h2>
            <div class="form-grid">
                <div class="field">
                    <label for="archive_id">Archive ID <span class="req">*</span></label>
                    <input type="text" id="archive_id" name="archive_id" value="<?= e($form['archive_id']) ?>" placeholder="e.g. AV-013" maxlength="20" required>
                </div>
                <div class="field">
                    <label for="year">Year <span class="req">*</span></label>
                    <input type="number" id="year" name="year" value="<?= e($form['year']) ?>" min="1700" max="2100" required>
                </div>
                <div class="field field-full">
                    <label for="title">Title <span class="req">*</span></label>
                    <input type="text" id="title" name="title" value="<?= e($form['title']) ?>" maxlength="255" required>
                </div>
                <div class="field">
                    <label for="category">Category <span class="req">*</span></label>
                    <select id="category" name="category" required>
                        <option value="">Select category</option>
                        <?php foreach (getCategoryList() as $c): ?>
                        <option value="<?= e($c) ?>" <?= $form['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="theme">Theme <span class="req">*</span></label>
                    <select id="theme" name="theme" required>
                        <option value="">Select theme</option>
                        <?php foreach (getThemeList() as $t): ?>
                        <option value="<?= e($t) ?>" <?= $form['theme'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="creator">Creator <span class="req">*</span></label>
                    <input type="text" id="creator" name="creator" value="<?= e($form['creator']) ?>" maxlength="150" required>
                </div>
                <div class="field">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" value="<?= e($form['location']) ?>" maxlength="150" placeholder="e.g. Canberra, ACT">
                </div>
                <div class="field">
                    <label for="access_status">Access status</label>
                    <select id="access_status" name="access_status">
                        <?php foreach (getAccessStatusList() as $s): ?>
                        <option value="<?= e($s) ?>" <?= $form['access_status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="digital_availability">Digital availability</label>
                    <select id="digital_availability" name="digital_availability">
                        <?php foreach (getAvailabilityList() as $s): ?>
                        <option value="<?= e($s) ?>" <?= $form['digital_availability'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field field-full">
                    <label for="description">Description <span class="req">*</span></label>
                    <textarea id="description" name="description" rows="5" maxlength="4000" required data-counter="4000"><?= e($form['description']) ?></textarea>
                    <p class="field-hint"><span data-counter-for="description">0</span> / 4000 characters</p>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= e($submitLabel) ?></button>
            <a class="btn btn-ghost" href="admin-archives.php">Cancel</a>
        </div>
    </form>
    <?php
}
