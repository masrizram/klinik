<?php
require 'config/config.php';
$pdo = Database::getInstance()->getConnection();
$tables = ['diseases', 'symptoms', 'rules', 'rule_symptoms'];
foreach ($tables as $table) {
    echo "=== $table ===\n";
    $stmt = $pdo->query("DESCRIBE $table");
    $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($cols as $col) {
        echo "  $col\n";
    }
    echo "\n";
}
