<?php
/**
 * Shared header/navigation for public pages.
 * Expects (optionally) $pageTitle and $activeNav to be set before include.
 */
$pageTitle = $pageTitle ?? 'NAA ArchiveVault by Faa';
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#041734">
<title><?= e($pageTitle) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%23041734'/%3E%3Ctext x='32' y='42' text-anchor='middle' font-family='Georgia,serif' font-weight='700' font-size='28' fill='%23F26306'%3EAV%3C/text%3E%3C/svg%3E">
<script>document.documentElement.classList.add('js');</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>

<a class="skip-link" href="#main-content">Skip to main content</a>

<header class="site-header" id="siteHeader">
    <div class="header-inner">
        <a class="brand" href="index.php">
            <span class="brand-mark" aria-hidden="true">AV</span>
            <span class="brand-text">
                <span class="brand-name">ArchiveVault</span>
                <span class="brand-by">by Faa</span>
            </span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="primaryNav">
            <span></span><span></span><span></span>
            <span class="sr-only">Menu</span>
        </button>

        <nav class="primary-nav" id="primaryNav" aria-label="Primary">
            <a href="index.php" class="nav-link <?= $activeNav === 'home' ? 'is-active' : '' ?>">Home</a>
            <?php if (isMemberLoggedIn()): ?>
            <a href="explore.php" class="nav-link <?= $activeNav === 'explore' ? 'is-active' : '' ?>">Explore</a>
            <a href="collections.php" class="nav-link <?= $activeNav === 'collections' ? 'is-active' : '' ?>">Collections</a>
            <a href="about.php" class="nav-link <?= $activeNav === 'about' ? 'is-active' : '' ?>">About</a>
            <a href="member-profile.php" class="nav-link <?= $activeNav === 'member' ? 'is-active' : '' ?>">Kelola Akun</a>
            <a href="search.php" class="nav-link nav-search <?= $activeNav === 'search' ? 'is-active' : '' ?>" aria-label="Search archives">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <span class="nav-search-label">Search</span>
            </a>
            <a href="logout.php?role=member" class="btn btn-primary btn-sm nav-cta">Sign out</a>
            <?php else: ?>
            <a href="register.php" class="nav-link <?= $activeNav === 'register' ? 'is-active' : '' ?>">Join</a>
            <a href="member-login.php" class="nav-link <?= $activeNav === 'member_login' ? 'is-active' : '' ?>">Member Login</a>
            <a href="<?= isAdminLoggedIn() ? 'admin-dashboard.php' : 'login.php' ?>" class="btn btn-primary btn-sm nav-cta"><?= isAdminLoggedIn() ? 'Admin Panel' : 'Admin Login' ?></a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main id="main-content" class="page-enter">
