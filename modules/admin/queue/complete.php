<?php
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM patient_queue WHERE id = :id");
$stmt->execute([':id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    header('Location: index.php');
    exit;
}

$stmt = $db->prepare("UPDATE patient_queue SET status = 'completed', completed_at = NOW() WHERE id = :id");
$stmt->execute([':id' => $id]);

header('Location: index.php?updated=1');
exit;
?>

