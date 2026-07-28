<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../../modules/libraries/Auth.php';
    $auth = new Auth();
    $auth->requireAdmin();
    $db = Database::getInstance()->getConnection();
    $queue_id = (int)($_POST['queue_id'] ?? 0);
    $doctor_id = !empty($_POST['doctor_id']) ? (int)$_POST['doctor_id'] : null;
    $stmt = $db->prepare("UPDATE patient_queue SET assigned_doctor_id = :did WHERE id = :id");
    $stmt->execute([':did' => $doctor_id, ':id' => $queue_id]);
    header('Location: index.php?updated=1');
    exit;
}
header('Location: index.php');
exit;
?>
