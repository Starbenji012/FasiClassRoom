<?php
/**
 * scripts/create_database.php
 * Usage: php scripts/create_database.php
 * Adjust database credentials below if needed.
 */

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$dbname = getenv('DB_NAME') ?: 'fasichat_db';
$schemaFile = __DIR__ . '/../schema.sql';

try {
    $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, $user, $pass, $options);
    echo "Connected to MySQL server at {$host}:{$port}\n";

    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . addslashes($dbname) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database '{$dbname}' created or already exists.\n";

    // Select database
    $pdo->exec("USE `" . addslashes($dbname) . "`");

    // Read schema
    if (!is_file($schemaFile) || !is_readable($schemaFile)) {
        throw new RuntimeException("schema.sql not found or not readable at: {$schemaFile}");
    }

    $sql = file_get_contents($schemaFile);
    if ($sql === false) {
        throw new RuntimeException('Failed to read schema.sql');
    }

    // Execute schema
    $pdo->exec($sql);
    echo "Schema imported successfully.\n";

} catch (PDOException $e) {
    echo 'PDO error: ' . $e->getMessage() . PHP_EOL;
    exit(1);
} catch (Throwable $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

exit(0);
