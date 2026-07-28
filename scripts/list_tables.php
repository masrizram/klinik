<?php
require 'config/config.php';
$pdo = Database::getInstance()->getConnection();
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo implode("\n", $tables);
