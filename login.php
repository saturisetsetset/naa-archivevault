<?php
require_once __DIR__ . '/service/auth.php';
require_once __DIR__ . '/service/functions.php';

// Already logged in? Go straight to the dashboard.
if (isAdminLoggedIn()) {
    header('Location: admin-dashboard.php');
    exit;
}

const MAX_LOGIN_FAILS   = 5;
const LOGIN_LOCK_SECONDS = 60;

$error = '';
$now = time();
$lockedUntil = (int) ($_SESSION['login_lock_until'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($lockedUntil > $now) {
        $error = 'Too many failed attempts. Please wait ' . ($lockedUntil - $now) . ' seconds and try again.';
    } elseif (!verifyCsrf()) {
        $error = 'Your session expired. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $user = false;

        if ($username !== '' && $password !== '') {
            $pdo = getDbConnection();
            $stmt = $pdo->prepare('SELECT id_pengguna AS id, username, password_hash AS password, peran AS role FROM pengguna WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();
        }

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['login_fails'], $_SESSION['login_lock_until']);
            $_SESSION['admin_id']       = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_role']     = $user['role'];
            header('Location: admin-dashboard.php');
            exit;
        }

        $error = 'Invalid username or password.';
        $_SESSION['login_fails'] = (int) ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= MAX_LOGIN_FAILS) {
            $_SESSION['login_fails'] = 0;
            $_SESSION['login_lock_until'] = $now + LOGIN_LOCK_SECONDS;
            $error = 'Too many failed attempts. Please wait ' . LOGIN_LOCK_SECONDS . ' seconds and try again.';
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
<title>Admin Login — NAA ArchiveVault by Faa</title>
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
            <h2>Look after the archive.</h2>
            <p>Add new records, upload original images and keep the catalogue tidy.</p>
        </div>
        <p class="login-side-foot">Student prototype &middot; not an official NAA system</p>
    </aside>

    <main class="login-main">
        <div class="login-card anim" style="--d: 0">
            <h1>Admin login</h1>
            <p class="login-subtitle">Sign in to manage archive records.</p>

            <?php if ($error !== ''): ?>
            <p class="form-error-box" role="alert"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="post" action="login.php" novalidate>
                <?= csrfField() ?>
                <div class="field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required autocomplete="username" autofocus>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" required autocomplete="current-password">
                        <button type="button" class="pw-toggle" id="pwToggle" aria-label="Show password">Show</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Sign in</button>
            </form>

            <a class="back-link" href="index.php">&larr; Back to ArchiveVault</a>
        </div>
    </main>
</div>

<script src="script.js"></script>
</body>
</html>
