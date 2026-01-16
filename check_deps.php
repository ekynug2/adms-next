<?php
require_once __DIR__ . '/backend/app/core/Database.php';
$db = Database::getInstance()->getConnection();
$stmt = $db->query("SELECT * FROM departments");
$deps = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Count: " . count($deps) . "\n";
print_r($deps);
