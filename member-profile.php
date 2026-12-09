<?php
require_once __DIR__ . '/service/functions.php';

if (!isMemberLoggedIn()) {
    header('Location: member-login.php?next=member-profile.php');
    exit;
}

$member = fetchMemberById(currentMemberId());
if (!$member) {
    logoutMemberSession();
    header('Location: member-login.php');
    exit;
}

$pageTitle = 'Kelola Akun — NAA ArchiveVault by Faa';
$activeNav = 'member';
$saved  = false;
$errors = [];

$form = [
    'nama'                 => (string) $member['nama'],
    'email'                => (string) $member['email'],
    'telepon'              => (string) $member['telepon'],
    'tanggal_lahir'        => (string) $member['tanggal_lahir'],
    'kategori_anggota'     => (string) $member['kategori_anggota'],
    'tujuan'               => (string) $member['tujuan_penggunaan'],
    'minat'                => $member['minat'] ?? [],
    'new_password'         => '',
    'new_password_confirm' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Your session expired. Please reload the page and try again.';
    } else {
        list($errors, $clean) = validateMemberProfileForm($_POST);
        $form = $clean;
        if (empty($errors)) {
            $res = updateMemberProfile($member['id_anggota'], $clean);
            if (!$res['ok']) {
                $errors[] = $res['error'];
            } else {
                $member = fetchMemberById($member['id_anggota']);
                loginMemberSession($member, $member['minat'] ?? []);
                $form['new_password'] = '';
                $form['new_password_confirm'] = '';
                $saved = true;
            }
        }
    }
}

include __DIR__ . '/layout/header.php';
?>

<section class="page-intro">
    <div class="container">
        <p class="eyebrow anim" style="--d: 0">Kelola Akun Member</p>
        <h1 class="anim" style="--d: 60">Profil &amp; Minat Koleksi</h1>
        <p class="lead anim" style="--d: 120">
            Kelola identitas data diri kamu, ubah password akun, serta atur Collection Interests
            yang diprioritaskan di halaman utama ArchiveVault.
        </p>
    </div>
</section>

<section class="section section-top-tight">
    <div class="container container-narrow">
        <?php if ($saved): ?>
        <p class="notice-success" role="status">
            <span class="notice-check" aria-hidden="true">&#10003;</span>
            Data profil dan minat koleksi berhasil diperbarui!
        </p>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
        <div class="form-error-box" role="alert">
            <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="post" action="member-profile.php" class="record-form" novalidate>
            <?= csrfField() ?>

            <div class="form-section">
                <h2 class="form-section-title">Identitas Data Diri</h2>
                <div class="form-grid">
                    <div class="field field-full">
                        <label for="nama">Full name <span class="req">*</span></label>
                        <input type="text" id="nama" name="nama" value="<?= e($form['nama']) ?>" minlength="3" maxlength="80" required>
                    </div>
                    <div class="field">
                        <label for="email">Email <span class="req">*</span></label>
                        <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" maxlength="100" required>
                    </div>
                    <div class="field">
                        <label for="telepon">Phone <span class="req">*</span></label>
                        <input type="text" id="telepon" name="telepon" value="<?= e($form['telepon']) ?>" maxlength="16" required>
                    </div>
                    <div class="field">
                        <label for="tanggal_lahir">Date of birth <span class="req">*</span></label>
                        <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= e($form['tanggal_lahir']) ?>" min="1900-01-01" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="field">
                        <label for="tujuan">Purpose of use <span class="req">*</span></label>
                        <select id="tujuan" name="tujuan" required>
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
                <p class="form-section-hint">Kategori yang dipilih akan diprioritaskan paling atas di homepage kamu.</p>
                <div class="choice-grid" role="group" aria-label="Collection interests">
                    <?php foreach (getCategoryList() as $c): ?>
                    <label class="choice">
                        <input type="checkbox" name="minat[]" value="<?= e($c) ?>" <?= in_array($c, $form['minat'], true) ? 'checked' : '' ?>>
                        <span><?= e($c) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-section">
                <h2 class="form-section-title">Keamanan Password</h2>
                <p class="form-section-hint">Opsional — kosongkan jika tidak ingin mengubah password saat ini.</p>
                <div class="form-grid">
                    <div class="field">
                        <label for="new_password">New password</label>
                        <input type="password" id="new_password" name="new_password" minlength="6" maxlength="128" autocomplete="new-password">
                    </div>
                    <div class="field">
                        <label for="new_password_confirm">Confirm new password</label>
                        <input type="password" id="new_password_confirm" name="new_password_confirm" minlength="6" maxlength="128" autocomplete="new-password">
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a class="btn btn-outline" href="index.php">Ke Homepage</a>
                <a class="btn btn-ghost" href="logout.php?role=member">Sign out</a>
            </div>
        </form>
    </div>
</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
