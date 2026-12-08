<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('BASE_URL', '/FINAL-PROJECT/');
define('DB_HOST', 'localhost');
define('DB_NAME', 'canteen');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- Google OAuth ----

define('GOOGLE_CLIENT_ID',     '380394316754-ikam3322hbmti3cjvknvh5kk7gfhk3rt.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', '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');
define('GOOGLE_REDIRECT_URI',  'http://localhost/FINAL-PROJECT/google_callback.php');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die('DB connection failed: ' . htmlspecialchars($e->getMessage()));
}