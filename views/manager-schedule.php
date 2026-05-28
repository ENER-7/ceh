<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /?page=login');
    exit;
}

$pdo = getPDO();

$stmt = $pdo->prepare("SELECT r.name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$role = $stmt->fetchColumn();

if (!in_array($role, ['Менеджер', 'Администратор'])) {
    echo "<div class='container'><h1>Доступ запрещён</h1></div>";
    return;
}

$months_ru = ['', 'Января', 'Февраля', 'Марта', 'Апреля', 'Мая', 'Июня', 'Июля', 'Августа', 'Сентября', 'Октября', 'Ноября', 'Декабря'];

$success = '';

if (isset($_GET['cancel'])) {
    $stmt = $pdo->prepare("UPDATE schedule SET status = 'Отменена', reason_cancel = 'Отменено менеджером' WHERE id = ?");
    $stmt->execute([$_GET['cancel']]);
    $success = 'Тренировка отменена!';
}

$stmt = $pdo->query("
    SELECT s.*, tt.name AS training_type, tt.photo AS training_photo, t.id AS trainer_table_id,
           u.first_name, u.last_name, u.photo AS trainer_photo,
           (SELECT COUNT(*) FROM training_bookings WHERE schedule_id = s.id AND status = 'Записан') AS booked_count
    FROM schedule s
    JOIN training_types tt ON s.training_type_id = tt.id
    JOIN users u ON s.trainer_id = u.id
    JOIN trainers t ON u.id = t.user_id
    WHERE s.start_time >= NOW()
    ORDER BY s.start_time ASC
");
$trainings = $stmt->fetchAll();
?>

<div class="container">
    <h1>Управление тренировками</h1>
    <p class="section-subtitle">Добавляйте, редактируйте и отменяйте тренировки</p>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    
    <div class="schedule-list">
        <?php if (empty($trainings)): ?>
            <p class="empty-text">Нет запланированных тренировок.</p>
        <?php else: ?>
            <?php foreach ($trainings as $training): ?>
            <div class="schedule-card" style="background: linear-gradient(135deg, rgba(31, 31, 31, 0.92) 0%, rgba(31, 31, 31, 0.88) 100%), url('/img/background/<?= $training['training_photo'] ?: 'default-bg.jpg' ?>'); background-size: cover; background-position: center;">
                <h3 class="schedule-title"><?= htmlspecialchars($training['title']) ?></h3>
                <span class="schedule-type-badge"><?= htmlspecialchars($training['training_type']) ?></span>
                
                <p class="schedule-datetime">
                    <?= date('d', strtotime($training['start_time'])) ?> <?= $months_ru[date('n', strtotime($training['start_time']))] ?> в <?= date('H:i', strtotime($training['start_time'])) ?>
                </p>
                
                <p class="schedule-duration">
                    Длительность: <?= $training['duration'] ?> мин
                    <?php if ($training['place']): ?> • <?= htmlspecialchars($training['place']) ?><?php endif; ?>
                </p>
                
                <div class="schedule-footer">
                    <div class="schedule-trainer-row">
                        <a href="/?page=trainer&id=<?= $training['trainer_table_id'] ?>" class="trainer-link">
                            <div class="trainer-mini-photo">
                                <img src="/img/<?= $training['trainer_photo'] ?: 'trainer-default.png' ?>" alt="<?= htmlspecialchars($training['first_name']) ?>">
                            </div>
                            <span><?= htmlspecialchars($training['first_name'] . ' ' . $training['last_name']) ?></span>
                        </a>
                    </div>
                    
                    <div class="schedule-action-right">
                        <div class="schedule-participants">
                            <img src="/img/Cheloveki.png" alt="Участники" class="participants-icon-img">
                            <span><?= $training['booked_count'] ?> / <?= $training['max_participants'] ?></span>
                        </div>
                        
                        <a href="/?page=edit-training&id=<?= $training['id'] ?>" class="btn btn-outline btn-sm">Изменить</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Кнопка добавления -->
    <a href="/?page=manager-add-training" class="fab-btn" title="Добавить тренировку">+</a>
</div>