<?php
require_once __DIR__ . '/service/auth.php';

$role = $_GET['role'] ?? '';

if ($role === 'member') {
    logoutMemberSession();
    header('Location: index.php');
    exit;
}

if ($role === 'admin') {
    unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['admin_role']);
    header('Location: login.php');
    exit;
}

$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
