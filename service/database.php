<?php
/**
 * NAA ArchiveVault by Faa
 * Database connection configuration (PDO + MySQL).
 *
 * Local XAMPP/Laragon: the defaults below work as-is.
 * Cloud / Docker: set these environment variables instead of editing the file
 *   DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS
 *   DB_SSL=1            use TLS (required by most cloud MySQL providers)
 *   DB_SSL_CA=/path     optional CA bundle (default: the system CA store)
 *   DB_SSL_VERIFY=0     optional: skip certificate verification (not recommended)
 *   APP_DEBUG=1         show the technical connection error on screen
 */

function envOr($key, $default) {
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

define('DB_HOST', envOr('DB_HOST', 'localhost'));
define('DB_PORT', envOr('DB_PORT', '3306'));
define('DB_NAME', envOr('DB_NAME', 'archivevault'));
define('DB_USER', envOr('DB_USER', 'root'));
define('DB_PASS', envOr('DB_PASS', '')); // Default XAMPP/Laragon root password is empty.

function getDbConnection() {
    static $pdo = null;

    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            if (envOr('DB_SSL', '0') === '1') {
                $options[PDO::MYSQL_ATTR_SSL_CA] = envOr('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = envOr('DB_SSL_VERIFY', '1') !== '0';
            }
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            $detail = envOr('APP_DEBUG', DB_HOST === 'localhost' ? '1' : '0') === '1'
                ? ' (' . htmlspecialchars($e->getMessage()) . ')' : '';
            die('Database connection failed. Please check that the database is running and the '
                . '"' . htmlspecialchars(DB_NAME) . '" schema has been imported.' . $detail);
        }
    }

    return $pdo;
}
