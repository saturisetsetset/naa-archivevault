<?php
require_once __DIR__ . '/service/auth.php';
requireAdminLogin();
require_once __DIR__ . '/service/functions.php';

$pageTitle = 'Members — ArchiveVault Admin';
$activeAdminNav = 'members';

$keyword = trim($_GET['q'] ?? '');
$members = fetchMembers($keyword);

include __DIR__ . '/layout/admin-header.php';
?>

<header class="admin-topbar">
    <div>
        <h1>Members</h1>
        <p>Readers who registered through the public Join page.</p>
    </div>
    <a class="btn btn-outline" href="register.php" target="_blank" rel="noopener">Open Join page</a>
</header>

<section class="admin-content">
    <div class="admin-panel">
        <form method="get" action="admin-members.php" class="admin-search-form">
            <label for="memberSearch" class="sr-only">Search members by name or email</label>
            <input type="search" id="memberSearch" name="q" placeholder="Search by name or email…" value="<?= e($keyword) ?>">
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($keyword !== ''): ?><a class="btn btn-ghost" href="admin-members.php">Clear</a><?php endif; ?>
        </form>

        <p class="results-count-small"><?= count($members) ?> member<?= count($members) === 1 ? '' : 's' ?><?= $keyword !== '' ? ' for “' . e($keyword) . '”' : '' ?></p>

        <div class="table-scroll">
        <table class="admin-table">
            <thead><tr><th>Member</th><th>Type</th><th>Purpose</th><th>Interests</th><th>Loans</th><th>Registered</th></tr></thead>
            <tbody>
            <?php if (empty($members)): ?>
                <tr><td colspan="6" class="table-empty">No members found.</td></tr>
            <?php else: foreach ($members as $m): ?>
                <tr>
                    <td>
                        <p class="cell-title"><?= e($m['nama']) ?></p>
                        <p class="cell-sub"><?= e($m['email']) ?> &middot; <?= e($m['telepon']) ?></p>
                    </td>
                    <td><?= e($m['kategori_anggota']) ?></td>
                    <td><?= e($m['tujuan_penggunaan']) ?></td>
                    <td>
                        <?php if ($m['minat']): foreach ($m['minat'] as $i): ?><span class="chip chip-outline"><?= e($i) ?></span> <?php endforeach; else: ?><span class="muted">—</span><?php endif; ?>
                    </td>
                    <td><strong><?= (int) $m['jumlah_pinjam'] ?></strong></td>
                    <td><?= e(substr((string) $m['tanggal_daftar'], 0, 10)) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</section>

<?php include __DIR__ . '/layout/admin-footer.php'; ?>
