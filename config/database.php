<?php
declare(strict_types=1);
// Kredensial dibaca dengan urutan: config/credentials.php -> variabel lingkungan (DB_*) -> default lokal.
// File credentials.php dibuat otomatis saat deploy dari GitHub Secrets dan tidak ikut git.
$credentials = is_file(__DIR__ . '/credentials.php') ? require __DIR__ . '/credentials.php' : [];
$host = $credentials['host'] ?? (getenv('DB_HOST') ?: '127.0.0.1');
$port = $credentials['port'] ?? (getenv('DB_PORT') ?: '3306');
$db   = $credentials['db']   ?? (getenv('DB_NAME') ?: 'akuncihuy');
$user = $credentials['user'] ?? (getenv('DB_USER') ?: 'root');
$pass = $credentials['pass'] ?? (getenv('DB_PASS') ?: ''); // Default XAMPP. Change this if your MySQL password is different.
$charset = 'utf8mb4';
$dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('Koneksi database gagal. Periksa konfigurasi server.');
}
