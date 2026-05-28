<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /?page=login');
    exit;
}

$pdo = getPDO();

// Проверка роли
$stmt = $pdo->prepare("SELECT r.name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$role = $stmt->fetchColumn();

if ($role !== 'Тренер') {
    echo "<div class='container'><h1>Доступ запрещён</h1></div>";
    return;
}

// Получаем trainer_id
$stmt = $pdo->prepare("SELECT id FROM trainers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$trainer = $stmt->fetch();

if (!$trainer) {
    echo "<div class='container'><h1>Профиль тренера не найден</h1></div>";
    return;
}

$trainer_id = $trainer['id'];

// Удаление тренировки
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM schedule WHERE id = ? AND trainer_id = ?");
    $stmt->execute([$_GET['delete'], $_SESSION['user_id']]);
}

// Отмена тренировки
if (isset($_GET['cancel'])) {
    $stmt = $pdo->prepare("UPDATE schedule SET status = 'Отменена', reason_cancel = 'Отменено тренером' WHERE id = ? AND trainer_id = ?");
    $stmt->execute([$_GET['cancel'], $_SESSION['user_id']]);
}

// Галочка «Только сегодня»
$today_only = isset($_GET['today']) && $_GET['today'] === '1';

$sql = "
    SELECT s.*, tt.name AS training_type, tt.photo AS training_photo,
           (SELECT COUNT(*) FROM training_bookings WHERE schedule_id = s.id AND status = 'Записан') AS booked_count
    FROM schedule s
    JOIN training_types tt ON s.training_type_id = tt.id
    WHERE s.trainer_id = ?
    AND s.start_time >= DATE_SUB(NOW(), INTERVAL 1 DAY)
";
if ($today_only) {
    $sql .= " AND DATE(s.start_time) = CURDATE()";
}
$sql .= " ORDER BY s.start_time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$trainings = $stmt->fetchAll();
?>

<div class="container">
    <h1>Мои тренировки</h1>

    <!-- Галочка «Сегодня» -->
    <div class="filters-block" style="margin-bottom: 25px;">
        <label class="filter-checkbox">
            <input type="checkbox" id="todayFilter" <?= isset($_GET['today']) ? 'checked' : '' ?>>
            <span>Только сегодня</span>
        </label>
    </div>

    <a href="/?page=add-training" class="fab-btn" title="Добавить тренировку">+</a>
    
    <div class="schedule-list">
        <?php if (empty($trainings)): ?>
            <p class="empty-text">У вас пока нет тренировок.</p>
        <?php else: ?>
            <?php foreach ($trainings as $training): ?>
            <div class="schedule-card <?= $training['status'] === 'Отменена' ? 'schedule-cancelled' : '' ?>" 
                 style="background: linear-gradient(135deg, rgba(31, 31, 31, 0.92) 0%, rgba(31, 31, 31, 0.88) 100%), url('/img/background/<?= $training['training_photo'] ?: 'default-bg.jpg' ?>'); background-size: cover; background-position: center;">
                
                <div class="schedule-trainer-row">
                    <h3 class="schedule-title"><?= htmlspecialchars($training['title']) ?></h3>
                    <?php if ($training['status'] === 'Отменена'): ?>
                        <span class="badge-cancelled">Отменена</span>
                    <?php elseif ($training['status'] === 'Прошла'): ?>
                        <span class="badge-completed">Прошла</span>
                    <?php else: ?>
                        <span class="schedule-type-badge"><?= htmlspecialchars($training['training_type']) ?></span>
                    <?php endif; ?>
                </div>
                
                <p class="schedule-datetime">
                    <?= date('d.m.Y', strtotime($training['start_time'])) ?> в <?= date('H:i', strtotime($training['start_time'])) ?>
                </p>
                
                <p class="schedule-duration">
                    Длительность: <?= $training['duration'] ?> мин
                    <?php if ($training['place']): ?> • <?= htmlspecialchars($training['place']) ?><?php endif; ?>
                    <?php if ($training['is_personal'] === 'Да'): ?>
                        <span class="badge-personal">Персональная</span>
                    <?php endif; ?>
                </p>
                
                <div class="schedule-footer">
                    <div class="schedule-participants">
                        <img src="/img/Cheloveki.png" alt="Участники" class="participants-icon-img">
                        <span><?= $training['booked_count'] ?> / <?= $training['max_participants'] ?></span>
                    </div>
                    
                    <div class="schedule-action-right">
                        <?php if ($training['status'] === 'Запланирована'): ?>
                            <a href="/?page=edit-training&id=<?= $training['id'] ?>" class="btn btn-outline btn-sm">Изменить</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
    document.getElementById('todayFilter').addEventListener('change', function() {
        var url = new URL(window.location);
        if (this.checked) {
            url.searchParams.set('today', '1');
        } else {
            url.searchParams.delete('today');
        }
        window.location.href = url.toString();
    });
    </script>

</div>