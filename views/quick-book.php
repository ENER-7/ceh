<?php
if (!isset($_SESSION['user_id'])) {
    exit;
}

$pdo = getPDO();
$training_id = $_GET['id'] ?? 0;

// Проверяем, не записан ли уже
$stmt = $pdo->prepare("SELECT id FROM training_bookings WHERE client_id = ? AND schedule_id = ? AND status = 'Записан'");
$stmt->execute([$_SESSION['user_id'], $training_id]);
if ($stmt->fetch()) {
    exit;
}

// Проверяем места
$stmt = $pdo->prepare("SELECT COUNT(*) FROM training_bookings WHERE schedule_id = ? AND status IN ('Записан', 'Явился')");
$stmt->execute([$training_id]);
$booked = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT max_participants, is_personal FROM schedule WHERE id = ?");
$stmt->execute([$training_id]);
$training = $stmt->fetch();

if ($booked < $training['max_participants']) {
    // Записываем
    $stmt = $pdo->prepare("INSERT INTO training_bookings (client_id, schedule_id, booking_date, status) VALUES (?, ?, NOW(), 'Записан')");
    $stmt->execute([$_SESSION['user_id'], $training_id]);
    
    // Списываем занятие
    if ($training['is_personal'] === 'Да') {
        $stmt = $pdo->prepare("UPDATE client_abonements SET remaining_classes_coach = remaining_classes_coach - 1 WHERE client_id = ? AND remaining_classes_coach > 0 AND end_date >= CURDATE() ORDER BY end_date ASC LIMIT 1");
    } else {
        $stmt = $pdo->prepare("UPDATE client_abonements SET remaining_classes = remaining_classes - 1 WHERE client_id = ? AND remaining_classes > 0 AND end_date >= CURDATE() ORDER BY end_date ASC LIMIT 1");
    }
    $stmt->execute([$_SESSION['user_id']]);
}