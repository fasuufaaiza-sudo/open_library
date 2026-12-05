<?php
declare(strict_types=1);

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    // XAMPP defaults work locally. Set these environment values on hosted PHP
    // (or replace the values in your private hosting copy; never commit secrets).
    $host = getenv('OPEN_LIBRARY_DB_HOST') ?: '127.0.0.1';
    $name = getenv('OPEN_LIBRARY_DB_NAME') ?: 'open_library';
    $user = getenv('OPEN_LIBRARY_DB_USER') ?: 'root';
    $pass = getenv('OPEN_LIBRARY_DB_PASSWORD') ?: '';
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(503);
        exit('Database connection failed. Import database/open_library.sql and check config/database.php.');
    }
}
