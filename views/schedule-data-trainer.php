<?php
$pdo = getPDO();
$months_ru = ['', 'Января', 'Февраля', 'Марта', 'Апреля', 'Мая', 'Июня', 'Июля', 'Августа', 'Сентября', 'Октября', 'Ноября', 'Декабря'];

$filter_date = ($_GET['filter_date'] ?? '0') === '1';
$date_filter = $_GET['date'] ?? date('Y-m-d');
$type_filter = $_GET['type'] ?? '';
$sort = $_GET['sort'] ?? 'date_asc';

$sql = "
    SELECT s.*, tt.name AS training_type, tt.photo AS training_photo, u.first_name, u.last_name, u.photo AS trainer_photo,
           (SELECT COUNT(*) FROM training_bookings WHERE schedule_id = s.id AND status = 'Записан') AS booked_count
    FROM schedule s
    JOIN training_types tt ON s.training_type_id = tt.id
    JOIN users u ON s.trainer_id = u.id
    WHERE s.status = 'Запланирована' AND s.start_time >= NOW()
";
$params = [];
if ($filter_date) { $sql .= " AND DATE(s.start_time) = ?"; $params[] = $date_filter; }
if ($type_filter) { $sql .= " AND tt.name = ?"; $params[] = $type_filter; }

switch ($sort) {
    case 'date_desc': $sql .= " ORDER BY s.start_time DESC"; break;
    case 'type_asc': $sql .= " ORDER BY tt.name ASC, s.start_time ASC"; break;
    default: $sql .= " ORDER BY s.start_time ASC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trainings = $stmt->fetchAll();

if (empty($trainings)): ?>
    <p class="empty-text">Тренировок не найдено.</p>
<?php else: ?>
    <?php foreach ($trainings as $t): ?>
    <div class="schedule-card" style="background: linear-gradient(135deg, rgba(31,31,31,0.92) 0%, rgba(31,31,31,0.88) 100%), url('/img/background/<?= $t['training_photo'] ?: 'default-bg.jpg' ?>'); background-size: cover; background-position: center;">
        <h3 class="schedule-title"><?= htmlspecialchars($t['title']) ?></h3>
        <span class="schedule-type-badge"><?= htmlspecialchars($t['training_type']) ?></span>
        <p class="schedule-datetime"><?= date('d', strtotime($t['start_time'])) ?> <?= $months_ru[date('n', strtotime($t['start_time']))] ?> в <?= date('H:i', strtotime($t['start_time'])) ?></p>
        <p class="schedule-duration">
            <?= $t['duration'] ?> мин • <?= htmlspecialchars($t['place']) ?>
            <?php if ($t['is_personal'] === 'Да'): ?><span class="badge-personal">Персональная</span><?php endif; ?>
        </p>
        <div class="schedule-footer">
            <div class="schedule-trainer-row">
                <div class="trainer-mini-photo">
                    <img src="/img/<?= $t['trainer_photo'] ?: 'trainer-default.png' ?>" alt="<?= htmlspecialchars($t['first_name']) ?>">
                </div>
                <span style="color: #EBEBEB; font-weight: 600;"><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></span>
            </div>
            <div class="schedule-participants">
                <img src="/img/Cheloveki.png" alt="Участники" class="participants-icon-img">
                <span><?= $t['booked_count'] ?> / <?= $t['max_participants'] ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>