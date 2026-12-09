</main>

<footer class="site-footer surface-dark">
    <div class="footer-inner">
        <div class="footer-top">
            <div class="footer-brand-col">
                <a class="brand" href="index.php">
                    <span class="brand-mark" aria-hidden="true">AV</span>
                    <span class="brand-text">
                        <span class="brand-name">ArchiveVault</span>
                        <span class="brand-by">by Faa</span>
                    </span>
                </a>
                <p class="footer-tagline">Explore History Through Archives</p>
            </div>

            <nav class="footer-col" aria-label="Footer: explore">
                <p class="footer-heading">Explore</p>
                <?php if (isMemberLoggedIn()): ?>
                <a href="explore.php">Explore by theme</a>
                <a href="collections.php">All collections</a>
                <a href="search.php">Search archives</a>
                <?php else: ?>
                <a href="index.php">Homepage</a>
                <a href="register.php">Join to unlock archives</a>
                <a href="member-login.php">Member Login</a>
                <?php endif; ?>
            </nav>

            <nav class="footer-col" aria-label="Footer: project">
                <p class="footer-heading">Project</p>
                <?php if (isMemberLoggedIn()): ?>
                <a href="about.php">About</a>
                <a href="member-profile.php">Kelola Akun</a>
                <a href="logout.php?role=member">Sign out</a>
                <?php else: ?>
                <a href="register.php">Join as a member</a>
                <a href="member-login.php">Member Login</a>
                <?php endif; ?>
                <a href="login.php">Admin Login</a>
            </nav>
        </div>

        <p class="footer-disclaimer">
            NAA ArchiveVault by Faa is a student-designed web prototype developed using the
            National Archives of Australia as a study case. It is not an official NAA website or system,
            and it does not replace NAA's existing archival systems. Archive records shown here use
            dummy sample metadata and are not verified NAA collection records.
        </p>
        <p class="footer-copy">&copy; <?= date('Y') ?> NAA ArchiveVault by Faa. Student prototype.</p>
    </div>
</footer>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script src="script.js"></script>
</body>
</html>
