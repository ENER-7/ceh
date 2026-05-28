<?php
$pdo = getPDO();

$months_ru = ['', 'Января', 'Февраля', 'Марта', 'Апреля', 'Мая', 'Июня', 'Июля', 'Августа', 'Сентября', 'Октября', 'Ноября', 'Декабря'];

$filter_date = ($_GET['filter_date'] ?? '0') === '1';
$date_filter = $_GET['date'] ?? date('Y-m-d');
$type_filter = $_GET['type'] ?? '';
$sort = $_GET['sort'] ?? 'date_asc';

$sql = "
    SELECT s.*, tt.name AS training_type, tt.photo AS training_photo, u.first_name, u.last_name, u.photo AS trainer_photo, t.id AS trainer_table_id
    FROM schedule s
    JOIN training_types tt ON s.training_type_id = tt.id
    JOIN users u ON s.trainer_id = u.id
    JOIN trainers t ON u.id = t.user_id
    WHERE s.status = 'Запланирована' AND s.start_time >= NOW()
";
$params = [];

if ($filter_date) {
    $sql .= " AND DATE(s.start_time) = ?";
    $params[] = $date_filter;
}

if ($type_filter) {
    $sql .= " AND tt.name = ?";
    $params[] = $type_filter;
}

switch ($sort) {
    case 'date_desc':
        $sql .= " ORDER BY s.start_time DESC";
        break;
    case 'type_asc':
        $sql .= " ORDER BY tt.name ASC, s.start_time ASC";
        break;
    default:
        $sql .= " ORDER BY s.start_time ASC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trainings = $stmt->fetchAll();

if (empty($trainings)): ?>
    <p class="empty-text">Тренировок не найдено.</p>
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
            <?php if ($training['is_personal'] === 'Да'): ?>
                <span class="badge-personal">Персональная</span>
            <?php endif; ?>
        </p>
        
        <?php if ($training['description']): ?>
        <p class="schedule-desc"><?= htmlspecialchars($training['description']) ?></p>
        <?php endif; ?>
        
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
                    <span class="participants-text">
                        <?php
                        $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM training_bookings WHERE schedule_id = ? AND status = 'Записан'");
                        $stmt_count->execute([$training['id']]);
                        $booked = $stmt_count->fetchColumn();
                        ?>
                        <?= $booked ?> / <?= $training['max_participants'] ?>
                    </span>
                </div>
                
                <?php if (isset($_SESSION['user_id'])): 
                    $stmt_check = $pdo->prepare("SELECT id FROM training_bookings WHERE client_id = ? AND schedule_id = ? AND status = 'Записан'");
                    $stmt_check->execute([$_SESSION['user_id'], $training['id']]);
                    $already_booked = $stmt_check->fetch();
                    
                    $stmt_booked = $pdo->prepare("SELECT COUNT(*) FROM training_bookings WHERE schedule_id = ? AND status = 'Записан'");
                    $stmt_booked->execute([$training['id']]);
                    $total_booked = $stmt_booked->fetchColumn();
                    $has_spots = $total_booked < $training['max_participants'];
                    
                    if ($already_booked): ?>
                        <span class="btn btn-outline btn-sm" style="opacity: 0.5; cursor: default;">Вы записаны</span>
                    <?php elseif ($has_spots): ?>
                        <button onclick="bookTraining(<?= $training['id'] ?>)" class="btn btn-primary btn-sm">Записаться</button>
                    <?php else: ?>
                        <span class="btn btn-outline btn-sm" style="opacity: 0.5; cursor: default;">Нет мест</span>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="/?page=login" class="btn btn-outline btn-sm">Войти</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>