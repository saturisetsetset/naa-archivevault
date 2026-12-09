<?php
/**
 * NAA ArchiveVault by Faa
 * Session-based admin authentication guard + CSRF helpers.
 * Include this at the top of every admin page.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function requireAdminLogin() {
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function isAdminLoggedIn() {
    return !empty($_SESSION['admin_id']);
}

/* ---------- Member session helpers ---------- */

function isMemberLoggedIn() {
    return !empty($_SESSION['member_id']);
}

function hasFullArchiveAccess() {
    return isMemberLoggedIn();
}

function currentMemberId() {
    return (int) ($_SESSION['member_id'] ?? 0);
}

function currentMemberName() {
    return (string) ($_SESSION['member_name'] ?? '');
}

function currentMemberEmail() {
    return (string) ($_SESSION['member_email'] ?? '');
}

function loginMemberSession(array $member, array $interests = []) {
    session_regenerate_id(true);
    $_SESSION['member_id']        = (int) $member['id_anggota'];
    $_SESSION['member_name']      = (string) $member['nama'];
    $_SESSION['member_email']     = (string) $member['email'];
    $_SESSION['member_interests'] = array_values($interests);
}

function logoutMemberSession() {
    unset(
        $_SESSION['member_id'],
        $_SESSION['member_name'],
        $_SESSION['member_email'],
        $_SESSION['member_interests']
    );
}

/* ---------- Safe local redirect helper ---------- */

function sanitizeLocalRedirect($target, $fallback = 'index.php') {
    $target = trim((string) $target);
    if ($target === '' || preg_match('#^(https?:)?//#i', $target) || strpos($target, "\n") !== false || strpos($target, "\r") !== false) {
        return $fallback;
    }
    return ltrim($target, '/');
}

/* ---------- CSRF protection for every admin POST form ---------- */

function csrfToken() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField() {
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function verifyCsrf() {
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}
