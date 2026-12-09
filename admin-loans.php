<?php
require_once __DIR__ . '/service/auth.php';
requireAdminLogin();
require_once __DIR__ . '/service/functions.php';

$pageTitle = 'Loans — ArchiveVault Admin';
$activeAdminNav = 'loans';

$errors = [];
$form = ['id_anggota' => '', 'tanggal' => date('Y-m-d'), 'items' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Your session expired. Please reload the page and try again.';
    } elseif (($_POST['action'] ?? '') === 'delete') {
        deleteLoan((int) ($_POST['id'] ?? 0));
        header('Location: admin-loans.php?msg=deleted');
        exit;
    } else {
        $form['id_anggota'] = (string) ($_POST['id_anggota'] ?? '');
        $form['tanggal']    = trim((string) ($_POST['tanggal'] ?? ''));
        $form['items']      = is_array($_POST['items'] ?? null) ? array_map('strval', $_POST['items']) : [];
        $res = createLoan((int) $form['id_anggota'], $form['items'], $form['tanggal']);
        if ($res['error'] === null) {
            header('Location: admin-loans.php?msg=created');
            exit;
        }
        $errors[] = $res['error'];
    }
}

$notices = ['created' => 'Loan recorded.', 'deleted' => 'Loan deleted.'];
$notice  = $notices[$_GET['msg'] ?? ''] ?? '';

$members  = fetchMemberOptions();
$archives = fetchArchiveOptions();
$loans    = fetchLoans(50);

include __DIR__ . '/layout/admin-header.php';
?>

<header class="admin-topbar">
    <div>
        <h1>Loans</h1>
        <p>Record which archives a member consulted or borrowed.</p>
    </div>
</header>

<section class="admin-content">
    <?php if ($notice !== ''): ?>
    <p class="notice-success" role="status"><span class="notice-check" aria-hidden="true">&#10003;</span> <?= e($notice) ?></p>
    <?php endif; ?>

    <div class="admin-panel">
        <div class="admin-panel-header"><h2>Record a loan</h2></div>
        <?php if (!empty($errors)): ?>
        <div class="form-error-box" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <?php if (empty($members)): ?>
            <p class="muted">No members yet. Ask a reader to register on the <a class="link-underline" href="register.php">Join page</a> first.</p>
        <?php else: ?>
        <form method="post" action="admin-loans.php" class="record-form" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create">
            <div class="form-grid">
                <div class="field">
                    <label for="id_anggota">Member <span class="req">*</span></label>
                    <select id="id_anggota" name="id_anggota" required>
                        <option value="">Select member</option>
                        <?php foreach ($members as $m): ?>
                        <option value="<?= (int) $m['id_anggota'] ?>" <?= (string) $m['id_anggota'] === $form['id_anggota'] ? 'selected' : '' ?>><?= e($m['nama']) ?> — <?= e($m['email']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="tanggal">Loan date <span class="req">*</span></label>
                    <input type="date" id="tanggal" name="tanggal" value="<?= e($form['tanggal']) ?>" required>
                </div>
            </div>
            <div class="field">
                <label>Archives <span class="req">*</span></label>
                <div class="choice-grid choice-grid-wide" role="group" aria-label="Archives in this loan">
                    <?php foreach ($archives as $a): ?>
                    <label class="choice"><input type="checkbox" name="items[]" value="<?= e($a['nomor_inventaris']) ?>" <?= in_array($a['nomor_inventaris'], $form['items'], true) ? 'checked' : '' ?>><span><strong class="mono"><?= e($a['nomor_inventaris']) ?></strong> <?= e($a['judul_koleksi']) ?></span></label>
                    <?php endforeach; ?>
                </div>
                <p class="field-hint">A loan must contain at least one archive.</p>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Save loan</button></div>
        </form>
        <?php endif; ?>
    </div>

    <div class="admin-panel">
        <div class="admin-panel-header"><h2>Loan history</h2></div>
        <div class="table-scroll">
        <table class="admin-table">
            <thead><tr><th>No.</th><th>Date</th><th>Member</th><th>Archives</th><th class="th-actions">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($loans)): ?>
                <tr><td colspan="5" class="table-empty">No loans recorded yet.</td></tr>
            <?php else: foreach ($loans as $l): ?>
                <tr>
                    <td class="mono">#<?= (int) $l['id'] ?></td>
                    <td><?= e($l['tanggal']) ?></td>
                    <td><p class="cell-title"><?= e($l['nama']) ?></p><p class="cell-sub"><?= e($l['email']) ?></p></td>
                    <td>
                        <?php foreach ($l['items'] as $it): ?>
                        <p class="cell-sub loan-item"><strong class="mono"><?= e($it['nomor_inventaris']) ?></strong> <?= e($it['judul_koleksi']) ?>
                            <span class="chip chip-outline"><?= e($it['nama_kategori']) ?></span>
                            <span class="muted">fine Rp<?= number_format((int) $it['tarif_denda'], 0, ',', '.') ?>/day</span></p>
                        <?php endforeach; ?>
                    </td>
                    <td class="table-actions">
                        <form method="post" action="admin-loans.php" onsubmit="return confirm('Delete this loan?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                            <button type="submit" class="btn btn-ghost btn-xs action-delete">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</section>

<?php include __DIR__ . '/layout/admin-footer.php'; ?>
