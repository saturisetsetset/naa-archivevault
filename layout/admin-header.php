<?php
/**
 * Shared header/sidebar for admin pages.
 * Expects $pageTitle and $activeAdminNav to be set before include.
 * Assumes auth.php has already been required and requireAdminLogin() called.
 */
$pageTitle = $pageTitle ?? 'Admin — NAA ArchiveVault by Faa';
$activeAdminNav = $activeAdminNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#041734">
<title><?= e($pageTitle) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%23041734'/%3E%3Ctext x='32' y='42' text-anchor='middle' font-family='Georgia,serif' font-weight='700' font-size='28' fill='%23F26306'%3EAV%3C/text%3E%3C/svg%3E">
<script>document.documentElement.classList.add('js');</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body class="admin-body">

<div class="admin-shell">
    <aside class="admin-sidebar surface-dark">
        <a class="brand admin-brand" href="admin-dashboard.php">
            <span class="brand-mark" aria-hidden="true">AV</span>
            <span class="brand-text">
                <span class="brand-name">ArchiveVault</span>
                <span class="brand-by">Admin</span>
            </span>
        </a>

        <nav class="admin-nav" aria-label="Admin">
            <a href="admin-dashboard.php" class="<?= $activeAdminNav === 'dashboard' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg>
                Dashboard
            </a>
            <a href="admin-archives.php" class="<?= $activeAdminNav === 'archives' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="5" rx="2"/><path d="M5 9v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9"/><path d="M10 13h4"/></svg>
                Archive Data
            </a>
            <a href="admin-add.php" class="<?= $activeAdminNav === 'add' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
                Add Archive
            </a>
            <a href="admin-members.php" class="<?= $activeAdminNav === 'members' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.7a3.5 3.5 0 0 1 0 6.6M21.5 20a6.5 6.5 0 0 0-4-6"/></svg>
                Members
            </a>
            <a href="admin-loans.php" class="<?= $activeAdminNav === 'loans' ? 'is-active' : '' ?>">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h11a3 3 0 0 1 3 3v11H7a3 3 0 0 1-3-3z"/><path d="M8 9h6M8 13h6"/></svg>
                Loans
            </a>
        </nav>

        <div class="admin-sidebar-footer">
            <p class="admin-user">Signed in as<br><strong><?= e($_SESSION['admin_username'] ?? 'admin') ?></strong></p>
            <a class="btn btn-outline btn-sm btn-block" href="logout.php">Logout</a>
            <a class="back-link" href="index.php">&larr; View public site</a>
        </div>
    </aside>

    <div class="admin-main page-enter">
