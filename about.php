<?php
require_once __DIR__ . '/service/functions.php';

$pageTitle = 'About — NAA ArchiveVault by Faa';
$activeNav = 'about';

include __DIR__ . '/layout/header.php';
?>

<section class="page-intro">
    <div class="container">
        <p class="eyebrow anim" style="--d: 0">About this project</p>
        <h1 class="anim" style="--d: 60">About ArchiveVault</h1>
        <p class="lead anim" style="--d: 120">
            A university semester project exploring how digital archive collections can be made easier
            to browse, search and understand.
        </p>
    </div>
</section>

<section class="section section-top-tight">
    <div class="container container-narrow">
        <div class="prose">
            <p>
                NAA ArchiveVault by Faa explores how digital archive collections can be made easier to
                browse, search and understand — particularly for visitors who are not familiar with
                professional archival search systems.
            </p>
            <p>
                The prototype uses the <strong>National Archives of Australia (NAA)</strong> as a real-world
                study case: an institution responsible for preserving and providing access to archival
                records of enduring value, particularly records created by the Australian Government and
                Commonwealth institutions. The collection types represented here — documents,
                photographs, posters, audiovisual materials, and digital records — reflect the kinds of
                material NAA manages.
            </p>
        </div>

        <h2 class="about-heading" data-reveal>Search vs. Explore</h2>
        <div class="two-up">
            <div class="feature-card" data-reveal>
                <span class="feature-num">01</span>
                <h3>Search</h3>
                <p>For visitors who already know roughly what they want: search across titles, creators, themes, categories and years.</p>
            </div>
            <div class="feature-card" data-reveal style="--i: 1">
                <span class="feature-num">02</span>
                <h3>Explore</h3>
                <p>For visitors who don't: move through archives by theme, category and period, and discover records you didn't know to look for.</p>
            </div>
        </div>

        <div class="prose">
            <h2 class="about-heading" data-reveal>A note on the data</h2>
            <p>
                All archive records in this prototype use dummy, sample metadata inspired by the types of
                collections NAA manages. They are illustrative only and must not be treated as verified NAA
                collection records. Any "digital copy" links in this prototype open sample files, not
                official NAA digital files.
            </p>
        </div>

        <div class="note-box note-box-lg" data-reveal>
            <span class="note-icon" aria-hidden="true">i</span>
            <p>
                <strong>NAA ArchiveVault by Faa</strong> is a student-designed web prototype developed
                using the National Archives of Australia as a study case. It is not an official NAA
                website or system, and it does not replace NAA's existing archival systems. For genuine
                archival research, please visit the official National Archives of Australia website.
            </p>
        </div>
    </div>
</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
