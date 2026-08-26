<?php
// Nepal Rescue — central config: DB connection, session, admin credentials.
//
// These DB_* values currently point at the local Docker MySQL started by
// `docker-compose up -d` (see docker-compose.yml) — for local testing only.
// BEFORE UPLOADING TO BABAL HOST: replace all four with the DB host/name/
// user/password from your Babal Host cPanel "MySQL Databases" page, and
// remove/comment out the DB_PORT line (shared hosting uses the default
// port via 'localhost').

date_default_timezone_set('Asia/Kathmandu');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_NAME', 'hexa_rescue');
define('DB_USER', 'hexa_user');
define('DB_PASS', 'hexa_pass');

// Default admin login: username "admin", password "HexaRescue@2026".
// CHANGE THESE before going live — replace ADMIN_PASSWORD_HASH with the output of:
//   php -r "echo password_hash('your-new-password', PASSWORD_DEFAULT), PHP_EOL;"
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD_HASH', '$2y$12$DuX7rbJmakyAZsK0.HFNLOq6neV0TUS1cESJLjFwyMtAPsfDT5ehm');

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', 'uploads/');
define('MAX_UPLOAD_BYTES', 8 * 1024 * 1024); // 8MB before compression

error_reporting(E_ALL);
ini_set('display_errors', '0'); // set to '1' temporarily while debugging locally

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . (defined('DB_PORT') ? DB_PORT : 3306) . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('Database connection failed. / डाटाबेस जडान असफल भयो।');
}
