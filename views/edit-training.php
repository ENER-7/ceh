<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /?page=login');
    exit;
}

$pdo = getPDO();

$stmt = $pdo->prepare("SELECT r.name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$role = $stmt->fetchColumn();

if (!in_array($role, ['Тренер', 'Менеджер', 'Администратор'])) {
    echo "<div class='container'><h1>Доступ запрещён</h1></div>";
    return;
}

$id = $_GET['id'] ?? 0;
$success = '';
$error = '';

// Подтверждение прихода (Явился)
if (isset($_POST['confirm_booking'])) {
    $booking_id = $_POST['confirm_booking'];
    $stmt = $pdo->prepare("UPDATE training_bookings SET status = 'Явился' WHERE id = ?");
    $stmt->execute([$booking_id]);
    
    $stmt = $pdo->prepare("INSERT INTO visit_history (visitor_id, booking_id, start_time) SELECT client_id, id, NOW() FROM training_bookings WHERE id = ?");
    $stmt->execute([$booking_id]);
}

// Отметка «Пропустил»
if (isset($_POST['noshow_booking'])) {
    $booking_id = $_POST['noshow_booking'];
    $stmt = $pdo->prepare("UPDATE training_bookings SET status = 'Пропустил' WHERE id = ?");
    $stmt->execute([$booking_id]);
}

$stmt = $pdo->prepare("
    SELECT s.*, tt.name AS training_type
    FROM schedule s
    JOIN training_types tt ON s.training_type_id = tt.id
    WHERE s.id = ?
");
$stmt->execute([$id]);
$training = $stmt->fetch();

if (!$training) {
    echo "<div class='container'><h1>Тренировка не найдена</h1></div>";
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['confirm_booking']) && !isset($_POST['noshow_booking'])) {
    $title = trim($_POST['title'] ?? '');
    $place = trim($_POST['place'] ?? '');
    $start_time = $_POST['start_time'] ?? '';
    $duration = $_POST['duration'] ?? 60;
    $max_participants = $_POST['max_participants'] ?? 20;
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'Запланирована';
    $reason_cancel = trim($_POST['reason_cancel'] ?? '');
    
    if (empty($title) || empty($place) || empty($start_time)) {
        $error = 'Заполните обязательные поля';
    } elseif ($status === 'Отменена' && empty($reason_cancel)) {
        $error = 'Укажите причину отмены';
    } else {
        $final_reason = $status === 'Отменена' ? $reason_cancel : null;
        $stmt = $pdo->prepare("UPDATE schedule SET title=?, place=?, start_time=?, duration=?, max_participants=?, description=?, status=?, reason_cancel=? WHERE id=?");
        $stmt->execute([$title, $place, $start_time, $duration, $max_participants, $description, $status, $final_reason, $id]);
        $success = 'Тренировка обновлена!';
        
        $stmt = $pdo->prepare("
            SELECT s.*, tt.name AS training_type
            FROM schedule s
            JOIN training_types tt ON s.training_type_id = tt.id
            WHERE s.id = ?
        ");
        $stmt->execute([$id]);
        $training = $stmt->fetch();
    }
}

$types = $pdo->query("SELECT * FROM training_types ORDER BY name")->fetchAll();

$stmt = $pdo->prepare("
    SELECT u.id, u.first_name, u.last_name, u.phone, tb.id AS booking_id, tb.status, tb.booking_date
    FROM training_bookings tb
    JOIN users u ON tb.client_id = u.id
    WHERE tb.schedule_id = ?
    ORDER BY tb.booking_date DESC
");
$stmt->execute([$id]);
$bookings = $stmt->fetchAll();

$booked_count = count(array_filter($bookings, function($b) { return $b['status'] === 'Записан' || $b['status'] === 'Явился'; }));
?>

<div class="container">    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="edit-training-grid">
        <!-- Левая колонка: форма -->
        <div class="edit-form-block">
            <h2>Редактирование: <?= htmlspecialchars($training['title']) ?></h2>
            
            <form method="POST">
                <div class="form-group">
                    <label>Название тренировки</label>
                    <input type="text" name="title" required value="<?= htmlspecialchars($_POST['title'] ?? $training['title']) ?>" placeholder="Например: Кроссфит для начинающих">
                </div>
                
                <div class="form-row">
                    <div class="form-group form-group-half">
                        <label>Место проведения</label>
                        <input type="text" name="place" required value="<?= htmlspecialchars($_POST['place'] ?? $training['place']) ?>" placeholder="Зал №1">
                    </div>
                    <div class="form-group form-group-half">
                        <label>Дата и время начала</label>
                        <input type="datetime-local" name="start_time" required value="<?= date('Y-m-d\TH:i', strtotime($_POST['start_time'] ?? $training['start_time'])) ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group form-group-half">
                        <label>Длительность (минут)</label>
                        <input type="number" name="duration" min="30" max="180" value="<?= htmlspecialchars($_POST['duration'] ?? $training['duration']) ?>">
                    </div>
                    <div class="form-group form-group-half">
                        <label>Максимум участников</label>
                        <input type="number" name="max_participants" min="1" max="50" value="<?= htmlspecialchars($_POST['max_participants'] ?? $training['max_participants']) ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Описание</label>
                    <textarea name="description" rows="4" placeholder="Опишите тренировку..."><?= htmlspecialchars($_POST['description'] ?? $training['description'] ?? '') ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group form-group-half">
                        <label>Статус</label>
                        <select name="status" id="trainingStatus">
                            <option value="Запланирована" <?= ($_POST['status'] ?? $training['status']) === 'Запланирована' ? 'selected' : '' ?>>Запланирована</option>
                            <option value="Отменена" <?= ($_POST['status'] ?? $training['status']) === 'Отменена' ? 'selected' : '' ?>>Отменена</option>
                            <option value="Прошла" <?= ($_POST['status'] ?? $training['status']) === 'Прошла' ? 'selected' : '' ?>>Прошла</option>
                        </select>
                    </div>
                    <div class="form-group form-group-half" style="display: flex; align-items: flex-end;">
                        <button type="submit" name="save_training" class="btn btn-primary" style="width: 100%;">Сохранить изменения</button>
                    </div>
                </div>
                
                <div class="form-group" id="cancelReasonGroup" style="display: <?= ($_POST['status'] ?? $training['status']) === 'Отменена' ? 'block' : 'none' ?>;">
                    <label>Причина отмены *</label>
                    <textarea name="reason_cancel" rows="2" placeholder="Укажите причину отмены..."><?= htmlspecialchars($_POST['reason_cancel'] ?? $training['reason_cancel'] ?? '') ?></textarea>
                </div>
            </form>
        </div>
        
        <!-- Правая колонка: записанные -->
        <div class="edit-users-block">
            <h2>Записанные пользователи</h2>
            <p class="booked-count">Всего: <strong><?= $booked_count ?></strong> из <?= $training['max_participants'] ?></p>
            
            <?php if (empty($bookings)): ?>
                <p class="empty-text">Никто не записан.</p>
            <?php else: ?>
                <div class="bookings-list">
                    <?php foreach ($bookings as $booking): ?>
                    <div class="booking-user-card">
                        <div class="booking-user-info">
                            <p class="booking-user-name"><?= htmlspecialchars($booking['last_name'] . ' ' . $booking['first_name']) ?></p>
                            <p class="booking-user-phone"><?= htmlspecialchars($booking['phone']) ?></p>
                        </div>
                        
                        <?php if ($booking['status'] === 'Записан'): ?>
                        <div style="display: flex; gap: 5px;">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="confirm_booking" value="<?= $booking['booking_id'] ?>">
                                <button type="submit" class="btn btn-primary btn-sm" style="padding: 5px 10px; font-size: 12px;">Явился</button>
                            </form>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="noshow_booking" value="<?= $booking['booking_id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm" style="padding: 5px 10px; font-size: 12px;">Пропустил</button>
                            </form>
                        </div>
                        <?php elseif ($booking['status'] === 'Явился'): ?>
                            <span class="booking-status-small status-active">Явился</span>
                        <?php elseif ($booking['status'] === 'Пропустил'): ?>
                            <span class="booking-status-small status-cancelled">Пропустил</span>
                        <?php else: ?>
                            <span class="booking-status-small"><?= $booking['status'] ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.getElementById('trainingStatus').addEventListener('change', function() {
    const reasonGroup = document.getElementById('cancelReasonGroup');
    reasonGroup.style.display = this.value === 'Отменена' ? 'block' : 'none';
});
</script>