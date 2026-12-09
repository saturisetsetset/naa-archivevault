<?php
/**
 * Reusable archive components. Expects functions.php to be loaded.
 *   renderArchiveCard($a, $keyword)  -> grid card
 *   renderArchiveFeedItem($a)        -> Medium-style list row
 */

function renderArchiveCard(array $a, $keyword = '', $index = 0, array $matchedCategories = []) {
    $url     = 'archive-detail.php?id=' . urlencode($a['archive_id']);
    $img     = archiveImagePath($a['image']);
    $isMatch = !empty($matchedCategories) && in_array($a['category'], $matchedCategories, true);
    ob_start();
    ?>
    <article class="archive-card" data-reveal style="--i: <?= (int) $index ?>">
        <a class="archive-thumb" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e($img) ?>" alt="" loading="lazy">
        </a>
        <div class="archive-card-body">
            <p class="archive-card-meta">
                <span><?= e($a['category']) ?></span>
                <span class="dot-sep" aria-hidden="true"></span>
                <span><?= e($a['year']) ?></span>
                <?php if ($isMatch): ?>
                <span class="chip chip-interest">Interest match</span>
                <?php endif; ?>
            </p>
            <h3 class="archive-card-title">
                <a href="<?= e($url) ?>"><?= highlight($a['title'], $keyword) ?></a>
            </h3>
            <p class="archive-card-desc"><?= highlight(excerpt($a['description'], 120), $keyword) ?></p>
            <div class="archive-card-footer">
                <?= digitalAvailabilityBadge($a['digital_availability']) ?>
                <a class="link-arrow" href="<?= e($url) ?>">View details <span aria-hidden="true">&rarr;</span></a>
            </div>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

function renderArchiveFeedItem(array $a, $keyword = '', $index = 0, array $matchedCategories = []) {
    $url     = 'archive-detail.php?id=' . urlencode($a['archive_id']);
    $img     = archiveImagePath($a['image']);
    $isMatch = !empty($matchedCategories) && in_array($a['category'], $matchedCategories, true);
    ob_start();
    ?>
    <article class="feed-item" data-reveal style="--i: <?= (int) $index ?>">
        <div class="feed-main">
            <p class="feed-meta">
                <span class="avatar" aria-hidden="true"><?= e(creatorInitials($a['creator'])) ?></span>
                <span class="feed-creator"><?= highlight($a['creator'], $keyword) ?></span>
                <span class="dot-sep" aria-hidden="true"></span>
                <span><?= e($a['year']) ?></span>
            </p>
            <h3 class="feed-title"><a href="<?= e($url) ?>"><?= highlight($a['title'], $keyword) ?></a></h3>
            <p class="feed-desc"><?= highlight(excerpt($a['description'], 150), $keyword) ?></p>
            <div class="feed-foot">
                <?php if ($isMatch): ?><span class="chip chip-interest">Matches your interest</span><?php endif; ?>
                <span class="chip"><?= e($a['theme']) ?></span>
                <span class="feed-cat"><?= e($a['category']) ?></span>
                <?= digitalAvailabilityBadge($a['digital_availability']) ?>
            </div>
        </div>
        <a class="feed-thumb" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e($img) ?>" alt="" loading="lazy">
        </a>
    </article>
    <?php
    return ob_get_clean();
}

function renderMembershipLock($heading, $message, $nextUrl = 'collections.php') {
    $loginUrl = 'member-login.php?next=' . urlencode($nextUrl);
    ob_start();
    ?>
    <div class="lock-gate surface-dark" role="region" aria-label="Membership required">
        <div class="lock-gate-head">
            <span class="lock-badge" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            </span>
            <div>
                <p class="eyebrow">Akses Member Diperlukan</p>
                <h3><?= e($heading) ?></h3>
            </div>
        </div>
        <p class="lock-gate-copy"><?= e($message) ?></p>
        <div class="lock-gate-actions">
            <a class="btn btn-primary" href="register.php">Join membership (Free)</a>
            <a class="btn btn-outline" href="<?= e($loginUrl) ?>">Member login</a>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/** Full-page lock screen shown to guests who try to open protected archive pages. */
function renderLockedArchivePage($eyebrow, $heading, $message, $nextUrl = 'collections.php') {
    $loginUrl = 'member-login.php?next=' . urlencode($nextUrl);
    ob_start();
    ?>
    <section class="page-intro">
        <div class="container">
            <p class="eyebrow anim" style="--d: 0"><?= e($eyebrow) ?></p>
            <h1 class="anim" style="--d: 60"><?= e($heading) ?></h1>
            <p class="lead anim" style="--d: 120">Halaman ini hanya dapat diakses oleh member yang sudah login.</p>
        </div>
    </section>

    <section class="section section-top-tight">
        <div class="container container-narrow">
            <div class="lock-gate surface-dark" role="region" aria-label="Akses terkunci">
                <div class="lock-gate-head">
                    <span class="lock-badge" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    </span>
                    <div>
                        <p class="eyebrow">Terkunci &middot; Khusus Member</p>
                        <h3><?= e($heading) ?></h3>
                    </div>
                </div>
                <p class="lock-gate-copy"><?= e($message) ?></p>
                <div class="lock-gate-actions">
                    <a class="btn btn-primary" href="<?= e($loginUrl) ?>">Member Login</a>
                    <a class="btn btn-outline" href="register.php">Join Membership</a>
                    <a class="btn btn-ghost" href="index.php" style="color: var(--paper);">Kembali ke Home</a>
                </div>
            </div>
        </div>
    </section>
    <?php
    return ob_get_clean();
}
