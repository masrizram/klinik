<?php
require 'config/config.php';
$pdo = Database::getInstance()->getConnection();
$count = $pdo->query('SELECT COUNT(*) FROM diseases WHERE image IS NOT NULL AND image != ""')->fetchColumn();
echo "Diseases with images: $count\n";
$img = $pdo->query('SELECT image FROM diseases WHERE image IS NOT NULL AND image != "" LIMIT 1')->fetchColumn();
echo "Sample image: $img\n";
$symp_count = $pdo->query('SELECT COUNT(*) FROM symptoms')->fetchColumn();
echo "Symptoms count: $symp_count\n";
$rules_count = $pdo->query('SELECT COUNT(*) FROM rules')->fetchColumn();
echo "Rules count: $rules_count\n";
