<?php
/**
 * Public membership registration (Tugas 9: server-side validation, Tugas 11: anggota + minat_anggota).
 */
require_once __DIR__ . '/service/functions.php';

$pageTitle = 'Join — NAA ArchiveVault by Faa';
$activeNav = 'register';

$errors  = [];
$success = null;
$form = ['nama' => '', 'email' => '', 'password' => '', 'password_confirm' => '', 'telepon' => '', 'tanggal_lahir' => '', 'kategori_anggota' => '', 'tujuan' => '', 'minat' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Your session expired. Please reload the page and try again.';
    } else {
        list($errors, $clean) = validateMemberForm($_POST);
        $form = $clean;
        if (empty($errors)) {
            $res = registerMember($clean);
            if ($res['error'] !== null) {
                $errors[] = $res['error'];
            } else {
                $member = fetchMemberById($res['id']);
                if ($member) {
                    loginMemberSession($member, $member['minat'] ?? $clean['minat']);
                }
                $success = $clean;
            }
        }
    }
}

include __DIR__ . '/layout/header.php';
?>

<section class="page-intro">
    <div class="container">
        <p class="eyebrow anim" style="--d: 0">Membership</p>
        <h1 class="anim" style="--d: 60">Join ArchiveVault</h1>
        <p class="lead anim" style="--d: 120">
            Register as a member to unlock full access to all 100 archival records, high-resolution files,
            and a personalised homepage feed based on your collection interests.
        </p>
    </div>
</section>

<section class="section section-top-tight">
    <div class="container container-narrow">

        <?php if ($success !== null): ?>
        <p class="notice-success" role="status">
            <span class="notice-check" aria-hidden="true">&#10003;</span>
            Welcome, <?= e($success['nama']) ?>! Your membership is active and you are now signed in.
        </p>
        <div class="admin-panel">
            <h2>Registration summary</h2>
            <dl class="summary-list">
                <div><dt>Email</dt><dd><?= e($success['email']) ?></dd></div>
                <div><dt>Member type</dt><dd><?= e($success['kategori_anggota']) ?></dd></div>
                <div><dt>Purpose</dt><dd><?= e($success['tujuan']) ?></dd></div>
                <div><dt>Interests</dt><dd><?= e($success['minat'] ? implode(', ', $success['minat']) : 'None selected') ?></dd></div>
            </dl>
            <div class="form-actions" style="margin-top: 0;">
                <a class="btn btn-primary" href="index.php">View personalised homepage &rarr;</a>
                <a class="btn btn-outline" href="collections.php">Browse all collections</a>
            </div>
        </div>
        <?php else: ?>

        <?php if (!empty($errors)): ?>
        <div class="form-error-box" role="alert">
            <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <p class="hint-text" style="margin-bottom: 1.5rem;">
            Already have a membership? <a class="link-underline" href="member-login.php">Sign in here</a> to unlock the full database.
        </p>

        <form method="post" action="register.php" class="record-form" novalidate>
            <?= csrfField() ?>
            <div class="form-section">
                <h2 class="form-section-title">Your details</h2>
                <div class="form-grid">
                    <div class="field field-full">
                        <label for="nama">Full name <span class="req">*</span></label>
                        <input type="text" id="nama" name="nama" value="<?= e($form['nama']) ?>" minlength="3" maxlength="80" autocomplete="name" required>
                    </div>
                    <div class="field">
                        <label for="email">Email <span class="req">*</span></label>
                        <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" maxlength="100" inputmode="email" autocomplete="email" required>
                    </div>
                    <div class="field">
                        <label for="telepon">Phone <span class="req">*</span></label>
                        <input type="text" id="telepon" name="telepon" value="<?= e($form['telepon']) ?>" maxlength="16" inputmode="tel" placeholder="+6281234567890" autocomplete="tel" required>
                        <p class="field-hint">10–15 digits, a leading + is allowed.</p>
                    </div>
                    <div class="field">
                        <label for="password">Password <span class="req">*</span></label>
                        <input type="password" id="password" name="password" minlength="6" maxlength="128" autocomplete="new-password" required>
                        <p class="field-hint">At least 6 characters, used for member login.</p>
                    </div>
                    <div class="field">
                        <label for="password_confirm">Confirm password <span class="req">*</span></label>
                        <input type="password" id="password_confirm" name="password_confirm" minlength="6" maxlength="128" autocomplete="new-password" required>
                    </div>
                    <div class="field">
                        <label for="tanggal_lahir">Date of birth <span class="req">*</span></label>
                        <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= e($form['tanggal_lahir']) ?>" min="1900-01-01" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="field">
                        <label for="tujuan">Purpose of use <span class="req">*</span></label>
                        <select id="tujuan" name="tujuan" required>
                            <option value="">Select purpose</option>
                            <?php foreach (getMemberPurposeList() as $t): ?>
                            <option value="<?= e($t) ?>" <?= $form['tujuan'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h2 class="form-section-title">Member type <span class="req">*</span></h2>
                <div class="choice-grid" role="radiogroup" aria-label="Member type">
                    <?php foreach (getMemberTypeList() as $t): ?>
                    <label class="choice"><input type="radio" name="kategori_anggota" value="<?= e($t) ?>" <?= $form['kategori_anggota'] === $t ? 'checked' : '' ?> required><span><?= e($t) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-section">
                <h2 class="form-section-title">Collection interests</h2>
                <p class="form-section-hint">Optional — selected categories will be prioritised at the top of your homepage feed.</p>
                <div class="choice-grid" role="group" aria-label="Collection interests">
                    <?php foreach (getCategoryList() as $c): ?>
                    <label class="choice"><input type="checkbox" name="minat[]" value="<?= e($c) ?>" <?= in_array($c, $form['minat'], true) ? 'checked' : '' ?>><span><?= e($c) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Register &amp; unlock access</button>
                <button type="reset" class="btn btn-ghost">Clear</button>
            </div>
        </form>

        <div class="note-box note-box-lg">
            <span class="note-icon" aria-hidden="true">i</span>
            <p><strong>Prototype notice.</strong> This registration is part of a student project. It does not create an
            official National Archives of Australia account and the data is only used to demonstrate the database design.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
