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

    echo "Manually seeding Users...\n";
    
    // Truncate first to avoid dupes
    $pdo->exec("DELETE FROM users"); // delete is safer than truncate for FK checks usually, but we want reset. 
    // Actually we just reset DB so it's empty.
    
    $password = password_hash('password', PASSWORD_BCRYPT);
    $now = date('Y-m-d H:i:s');
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)");
    
    // Admin
    $stmt->execute(['Administrator', 'admin@example.com', $password, 1, $now, $now]);
    echo "Inserted Administrator.\n";
    
    // User
    $stmt->execute(['HR Staff', 'hr@example.com', $password, 2, $now, $now]);
    echo "Inserted HR Staff.\n";
    
    echo "Manual user seeding complete.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
