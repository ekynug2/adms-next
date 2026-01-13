<?php
require 'vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$host = $_ENV['DB_HOST'] ?? '127.0.0.1';
$db   = $_ENV['DB_DATABASE'] ?? 'hris-next_db';
$user = $_ENV['DB_USERNAME'] ?? 'root';
$pass = $_ENV['DB_PASSWORD'] ?? '';
$port = $_ENV['DB_PORT'] ?? '3306';

try {
    $dsn = "mysql:host=$host;dbname=$db;port=$port;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    echo "Connected to database $db.\n";
    
    // Disable Foreign Key Checks
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    
    $tables = [
        'users',
        'departments',
        'positions',
        'devices',
        'employees',
        'attendances',
        'device_commands',
        'audit_logs',
        'bio_templates',
        'roles',
        'phinxlog' // Drop migration log too to start fresh
    ];
    
    foreach ($tables as $table) {
        $sql = "DROP TABLE IF EXISTS `$table`";
        $pdo->exec($sql);
        echo "Dropped table $table.\n";
    }
    
    // Enable Foreign Key Checks
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    
    echo "Database reset complete.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
