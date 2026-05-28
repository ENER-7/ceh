<?php
$pdo = getPDO();
$query = trim($_GET['q'] ?? '');

$stmt = $pdo->prepare("SELECT id, last_name, first_name, phone FROM users WHERE role_id = 1 AND status = 'Активен' AND (phone LIKE ? OR last_name LIKE ? OR first_name LIKE ?) LIMIT 10");
$stmt->execute(["%$query%", "%$query%", "%$query%"]);
$clients = $stmt->fetchAll();

header('Content-Type: application/json');
echo json_encode($clients);
exit;