<?php
require_once __DIR__ . '/service/functions.php';

$next = sanitizeLocalRedirect($_GET['next'] ?? $_POST['next'] ?? 'index.php', 'index.php');

if (isMemberLoggedIn()) {
    header('Location: ' . $next);
    exit;
}

const MEMBER_MAX_LOGIN_FAILS    = 5;
const MEMBER_LOGIN_LOCK_SECONDS = 60;

$error = '';
$email = trim($_POST['email'] ?? '');
$now = time();
$lockedUntil = (int) ($_SESSION['member_login_lock_until'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($lockedUntil > $now) {
        $error = 'Too many failed attempts. Please wait ' . ($lockedUntil - $now) . ' seconds and try again.';
    } elseif (!verifyCsrf()) {
        $error = 'Your session expired. Please try again.';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $member = ($email !== '' && $password !== '') ? verifyMemberCredentials($email, $password) : false;

        if ($member) {
            unset($_SESSION['member_login_fails'], $_SESSION['member_login_lock_until']);
            loginMemberSession($member, $member['minat'] ?? []);
            header('Location: ' . $next);
            exit;
        }

        $error = 'Invalid email or password.';
        $_SESSION['member_login_fails'] = (int) ($_SESSION['member_login_fails'] ?? 0) + 1;
        if ($_SESSION['member_login_fails'] >= MEMBER_MAX_LOGIN_FAILS) {
            $_SESSION['member_login_fails'] = 0;
            $_SESSION['member_login_lock_until'] = $now + MEMBER_LOGIN_LOCK_SECONDS;
            $error = 'Too many failed attempts. Please wait ' . MEMBER_LOGIN_LOCK_SECONDS . ' seconds and try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#041734">
<title>Member Login — NAA ArchiveVault by Faa</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%23041734'/%3E%3Ctext x='32' y='42' text-anchor='middle' font-family='Georgia,serif' font-weight='700' font-size='28' fill='%23F26306'%3EAV%3C/text%3E%3C/svg%3E">
<script>document.documentElement.classList.add('js');</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body class="login-body">

<div class="login-shell">
    <aside class="login-side surface-dark">
        <a class="brand" href="index.php">
            <span class="brand-mark" aria-hidden="true">AV</span>
            <span class="brand-text">
                <span class="brand-name">ArchiveVault</span>
                <span class="brand-by">by Faa</span>
            </span>
        </a>
        <div class="login-side-copy">
            <h2>Unlock the full archive.</h2>
            <p>Sign in with your membership to browse all 100 archival records, view full digital copies, and see collections tailored to your interests.</p>
        </div>
        <p class="login-side-foot">Student prototype &middot; not an official NAA system</p>
    </aside>

    <main class="login-main">
        <div class="login-card anim" style="--d: 0">
            <h1>Member login</h1>
            <p class="login-subtitle">Sign in to unlock full archive access.</p>

            <?php if ($error !== ''): ?>
            <p class="form-error-box" role="alert"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="post" action="member-login.php" novalidate>
                <?= csrfField() ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email" autofocus>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" required autocomplete="current-password">
                        <button type="button" class="pw-toggle" id="pwToggle" aria-label="Show password">Show</button>
                    </div>
                    <p class="field-hint">Registered before passwords were enabled? Enter your date of birth (<span class="mono">YYYY-MM-DD</span>).</p>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Sign in as member</button>
            </form>

            <p class="hint-text" style="margin-top: 1.25rem;">
                Not a member yet? <a class="link-underline" href="register.php">Join ArchiveVault free</a>
            </p>
            <a class="back-link" href="index.php">&larr; Back to ArchiveVault</a>
        </div>
    </main>
</div>

<script src="script.js"></script>
</body>
</html>
