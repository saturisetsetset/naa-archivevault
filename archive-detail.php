<?php
require_once __DIR__ . '/service/functions.php';
require_once __DIR__ . '/layout/archive-card.php';

$archiveId = trim($_GET['id'] ?? '');

if (!isMemberLoggedIn()) {
    $pageTitle = 'Akses Arsip Terkunci — NAA ArchiveVault by Faa';
    $activeNav = 'collections';
    include __DIR__ . '/layout/header.php';
    $next = $archiveId !== '' ? 'archive-detail.php?id=' . urlencode($archiveId) : 'collections.php';
    echo renderLockedArchivePage(
        'Detail Arsip Terkunci',
        'Login sebagai member untuk membuka detail arsip',
        'Gambar arsip resolusi penuh, deskripsi lengkap, metadata, serta salinan digital terkunci bagi pengunjung yang belum login sebagai member.',
        $next
    );
    include __DIR__ . '/layout/footer.php';
    exit;
}

$archive   = $archiveId !== '' ? fetchArchiveByArchiveId($archiveId) : false;

// header.php escapes the title itself, so pass the raw string here.
$pageTitle = $archive ? $archive['title'] . ' — NAA ArchiveVault by Faa' : 'Archive Not Found — NAA ArchiveVault by Faa';
$activeNav = 'collections';

$related = $archive ? fetchRelatedArchives($archive, 3) : [];

include __DIR__ . '/layout/header.php';
?>

<?php if (!$archive): ?>

<section class="section">
    <div class="container container-narrow">
        <div class="empty-state">
            <p class="empty-title">Archive record not found</p>
            <p>It may have been removed, or the link may be incorrect.</p>
            <a class="btn btn-primary" href="collections.php">Back to collections</a>
        </div>
    </div>
</section>

<?php else:
    $hasFullAccess = hasFullArchiveAccess();
    $hasImage      = archiveHasImage($archive['image']);
    $imgUrl        = archiveImagePath($archive['image']);
    $isAvailable   = ($archive['digital_availability'] === 'Digital Copy Available');
    $description   = trim((string) $archive['description']);
    $location      = trim((string) $archive['location']);
    $detailSelfUrl = 'archive-detail.php?id=' . urlencode($archive['archive_id']);
?>

<article class="section detail-section">
    <div class="container container-article">

        <nav class="breadcrumb anim" style="--d: 0" aria-label="Breadcrumb">
            <a href="collections.php">Collections</a>
            <span aria-hidden="true">/</span>
            <a href="collections.php?theme=<?= urlencode($archive['theme']) ?>"><?= e($archive['theme']) ?></a>
            <span aria-hidden="true">/</span>
            <span class="breadcrumb-current"><?= e($archive['archive_id']) ?></span>
        </nav>

        <header class="detail-header">
            <div class="detail-chips anim" style="--d: 40">
                <span class="chip chip-solid"><?= e($archive['category']) ?></span>
                <a class="chip" href="collections.php?theme=<?= urlencode($archive['theme']) ?>"><?= e($archive['theme']) ?></a>
            </div>
            <h1 class="detail-title anim" style="--d: 100"><?= e($archive['title']) ?></h1>

            <div class="byline anim" style="--d: 160">
                <span class="avatar avatar-lg" aria-hidden="true"><?= e(creatorInitials($archive['creator'])) ?></span>
                <div class="byline-text">
                    <p class="byline-name"><?= e($archive['creator']) ?></p>
                    <p class="byline-sub">
                        <?= e($archive['year']) ?>
                        <?php if ($location !== ''): ?><span class="dot-sep" aria-hidden="true"></span><?= e($location) ?><?php endif; ?>
                    </p>
                </div>
                <div class="byline-actions">
                    <button type="button" class="btn btn-ghost btn-sm" id="copyLink" data-copy="<?= e('archive-detail.php?id=' . urlencode($archive['archive_id'])) ?>">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg>
                        Copy link
                    </button>
                </div>
            </div>
        </header>

        <figure class="detail-figure anim <?= !$hasFullAccess ? 'detail-figure-locked' : '' ?>" style="--d: 220">
            <img src="<?= e($imgUrl) ?>" alt="<?= e($archive['title']) ?>" id="detailImage">
            <?php if ($hasFullAccess && $hasImage): ?>
            <button type="button" class="figure-btn" id="openLightbox" data-full="<?= e($imgUrl) ?>" data-alt="<?= e($archive['title']) ?>">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg>
                View full size
            </button>
            <?php elseif (!$hasFullAccess): ?>
            <div class="detail-lock-overlay">
                <div class="detail-lock-overlay-inner">
                    <span class="lock-badge" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    </span>
                    <p>Full archival image &amp; digital copy are reserved for registered members.</p>
                    <a class="btn btn-primary btn-sm" href="member-login.php?next=<?= urlencode($detailSelfUrl) ?>">Sign in to unlock</a>
                </div>
            </div>
            <?php endif; ?>
        </figure>
        <?php if ($hasFullAccess && !$hasImage): ?>
            <p class="figure-note">No image has been uploaded for this record yet.</p>
        <?php endif; ?>

        <div class="detail-body">
            <div class="article-text">
                <h2 class="detail-subheading">About this record</h2>
                <?php if (!$hasFullAccess): ?>
                    <p class="article-body"><?= e(excerpt($description, 110)) ?></p>
                    <?= renderMembershipLock(
                        'Login or join membership to view full archive',
                        'Full archival descriptions, complete metadata dossiers, high-resolution images, and digital copy downloads are locked for guests.',
                        $detailSelfUrl
                    ) ?>
                <?php else: ?>
                    <?php if ($description !== ''): ?>
                        <p class="article-body"><?= nl2br(e($description)) ?></p>
                    <?php else: ?>
                        <p class="article-body is-empty">No description has been added for this record yet.</p>
                    <?php endif; ?>

                    <div class="note-box">
                        <span class="note-icon" aria-hidden="true">i</span>
                        <p>This record is prototype/sample content for demonstration purposes and has not been verified against an official archival source.</p>
                    </div>

                    <?php if ($isAvailable && $hasImage): ?>
                    <div class="detail-actions">
                        <a class="btn btn-primary" href="<?= e($imgUrl) ?>" target="_blank" rel="noopener">View digital copy</a>
                        <?php if (isUploadedImage($archive['image'])): ?>
                        <a class="btn btn-outline" href="<?= e($imgUrl) ?>" download>Download original</a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <aside class="meta-card" aria-label="Record details">
                <h2 class="meta-title">Record details</h2>
                <dl class="metadata-list">
                    <div><dt>Archive ID</dt><dd class="mono"><?= e($archive['archive_id']) ?></dd></div>
                    <div><dt>Category</dt><dd><?= e($archive['category']) ?></dd></div>
                    <div><dt>Theme</dt><dd><?= e($archive['theme']) ?></dd></div>
                    <div><dt>Year</dt><dd><?= e($archive['year']) ?></dd></div>
                    <?php if ($hasFullAccess): ?>
                    <div><dt>Creator</dt><dd><?= e($archive['creator']) ?></dd></div>
                    <div><dt>Location</dt><dd><?= $location !== '' ? e($location) : '<span class="muted">Not specified</span>' ?></dd></div>
                    <div><dt>Access</dt><dd><?= e($archive['access_status']) ?></dd></div>
                    <div><dt>Digital copy</dt><dd><?= digitalAvailabilityBadge($archive['digital_availability']) ?></dd></div>
                    <?php else: ?>
                    <div><dt>Full dossier</dt><dd><span class="muted">Locked &mdash; member login required</span></dd></div>
                    <?php endif; ?>
                </dl>
            </aside>
        </div>
    </div>
</article>

<?php if (!empty($related)): ?>
<section class="section related-section">
    <div class="container container-article">
        <div class="section-heading" data-reveal>
            <p class="eyebrow">Keep exploring</p>
            <h2>Related records</h2>
        </div>
        <div class="archive-grid">
            <?php foreach ($related as $i => $r): ?>
                <?= renderArchiveCard($r, '', $i) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<div class="lightbox" id="lightbox" hidden>
    <button type="button" class="lightbox-close" id="closeLightbox" aria-label="Close full size view">&times;</button>
    <img src="" alt="" id="lightboxImg">
</div>

<?php endif; ?>

<?php include __DIR__ . '/layout/footer.php'; ?>
