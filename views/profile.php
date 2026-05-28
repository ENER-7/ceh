<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /?page=login');
    exit;
}

$pdo = getPDO();

// Данные пользователя
$stmt = $pdo->prepare("
    SELECT u.*, r.name AS role_name 
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    WHERE u.id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Абонементы пользователя
$stmt = $pdo->prepare("
    SELECT ca.*, a.name AS abonement_name, a.count_sessions, a.count_sessions_coach AS abonement_coach
    FROM client_abonements ca 
    JOIN abonements a ON ca.abonement_id = a.id 
    WHERE ca.client_id = ? 
    AND ca.end_date >= CURDATE()
    AND (
        ca.remaining_classes IS NULL 
        OR ca.remaining_classes > 0 
        OR ca.remaining_classes_coach > 0
    )
    ORDER BY ca.purchase_date DESC
");
$stmt->execute([$_SESSION['user_id']]);
$abonements = $stmt->fetchAll();

// Календарь
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

$first_day = mktime(0, 0, 0, $month, 1, $year);
$days_in_month = date('t', $first_day);
$start_day = date('N', $first_day);

$months_ru = ['', 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];

// Дни посещений
$stmt = $pdo->prepare("
    SELECT DISTINCT DATE(start_time) AS visit_date 
    FROM visit_history 
    WHERE visitor_id = ? 
    AND MONTH(start_time) = ? 
    AND YEAR(start_time) = ?
");
$stmt->execute([$_SESSION['user_id'], $month, $year]);
$visit_dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Дни с записями на тренировки
$stmt = $pdo->prepare("
    SELECT DISTINCT DATE(s.start_time) AS booking_date
    FROM training_bookings tb
    JOIN schedule s ON tb.schedule_id = s.id
    WHERE tb.client_id = ?
    AND tb.status = 'Записан'
    AND MONTH(s.start_time) = ?
    AND YEAR(s.start_time) = ?
");
$stmt->execute([$_SESSION['user_id'], $month, $year]);
$booking_dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

// История посещений
$stmt = $pdo->prepare("
    SELECT * FROM visit_history 
    WHERE visitor_id = ? 
    ORDER BY start_time DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$visits = $stmt->fetchAll();
?>

<div class="container">
    <h1>Личный кабинет</h1>
    
    <div class="profile-grid">
        <!-- Левая колонка -->
        <div class="profile-sidebar">
            <div class="profile-avatar-large">
                <img src="/img/<?= $user['photo'] ?: 'avatar-default.png' ?>?t=<?= time() ?>" alt="<?= htmlspecialchars($user['first_name']) ?>">
            </div>
            <h2><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h2>
            
            <div class="profile-details">
                <p><strong>Телефон:</strong> <?= htmlspecialchars($user['phone']) ?></p>
                <p><strong>Почта:</strong> <?= htmlspecialchars($user['email'] ?? 'Не указана') ?></p>
                <p><strong>Дата рождения:</strong> <?= $user['date_birth'] ?? 'Не указана' ?></p>
                <p><strong>Статус:</strong> <span class="status-<?= $user['status'] === 'Активен' ? 'active' : 'blocked' ?>"><?= $user['status'] ?></span></p>
                <p><strong>С нами с:</strong> <?= date('d.m.Y', strtotime($user['date_registration'])) ?></p>
                <a href="/?page=edit-profile" class="btn btn-outline btn-block" style="margin-bottom: 10px;">Редактировать</a>
            </div>
            
            <a href="/?page=logout" class="btn btn-outline btn-block">Выйти</a>
        </div>
        
        <!-- Правая колонка -->
        <div class="profile-content">
            <?php if ($user['role_name'] === 'Пользователь'): ?>
            <!-- Мои абонементы -->
            <div class="profile-section">
                <h2>Мои абонементы</h2>
                <?php if (empty($abonements)): ?>
                    <p class="empty-text">У вас пока нет активных абонементов.</p>
                    <a href="/?page=abonements" class="btn btn-primary">Выбрать абонемент</a>
                <?php else: ?>
                    <?php foreach ($abonements as $abonement): 
                        $total_sessions = $abonement['count_sessions'] ?? 0;
                        $remaining = $abonement['remaining_classes'] ?? 0;
                        $percent = 0;
                        $label = '';
                        
                        if ($total_sessions) {
                            $used = $total_sessions - $remaining;
                            $percent = round(($used / $total_sessions) * 100);
                            $label = "Занятия: {$used} из {$total_sessions}";
                        } else {
                            $start = new DateTime($abonement['start_date']);
                            $end = new DateTime($abonement['end_date']);
                            $today = new DateTime();
                            $total_days = $start->diff($end)->days + 1;
                            $days_passed = $start->diff($today)->days;
                            if ($days_passed < 0) $days_passed = 0;
                            if ($days_passed > $total_days) $days_passed = $total_days;
                            $percent = $total_days ? round(($days_passed / $total_days) * 100) : 0;
                            $label = "Дней: {$days_passed} из {$total_days}";
                        }
                        
                        $total_coach = $abonement['remaining_classes_coach'] ?? 0;
                    ?>
                    <div class="abonement-item">
                        <div class="abonement-item-info">
                            <h3><?= htmlspecialchars($abonement['abonement_name']) ?></h3>
                            <p>Действует с <?= date('d.m.Y', strtotime($abonement['start_date'])) ?> по <?= date('d.m.Y', strtotime($abonement['end_date'])) ?></p>
                        </div>
                        
                        <div class="progress-block">
                            <div class="progress-label">
                                <span><?= $label ?></span>
                                <span><?= $percent ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= $percent ?>%;"></div>
                            </div>
                        </div>
                        
                        <?php if ($total_coach > 0): ?>
                        <div class="abonement-item-stats">
                            <span>С тренером: <?= $total_coach ?> занятий</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Ближайшая тренировка -->
            <div class="profile-section">
                <h2>Ближайшая тренировка</h2>
                <?php
                $stmt = $pdo->prepare("
                    SELECT tb.*, s.title AS training_title, s.start_time, s.place, tt.name AS training_type
                    FROM training_bookings tb
                    JOIN schedule s ON tb.schedule_id = s.id
                    JOIN training_types tt ON s.training_type_id = tt.id
                    WHERE tb.client_id = ? 
                    AND tb.status = 'Записан'
                    AND s.start_time >= NOW()
                    ORDER BY s.start_time ASC
                    LIMIT 1
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $booking = $stmt->fetch();
                ?>
                
                <?php if (!$booking): ?>
                    <p class="empty-text">У вас пока нет записей на тренировки.</p>
                <?php else: ?>
                    <div class="booking-item">
                        <div class="booking-item-info">
                            <h3><?= htmlspecialchars($booking['training_title']) ?></h3>
                            <p class="booking-type"><?= htmlspecialchars($booking['training_type']) ?></p>
                            <p class="booking-details">
                                <?= date('d.m.Y', strtotime($booking['start_time'])) ?> в <?= date('H:i', strtotime($booking['start_time'])) ?>
                                <?php if ($booking['place']): ?> • <?= htmlspecialchars($booking['place']) ?><?php endif; ?>
                            </p>
                        </div>
                        <span class="booking-status">Записан</span>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Календарь -->
            <div class="profile-section">
                <div class="calendar-header">
                    <a href="#" class="calendar-nav" onclick="changeMonth(-1); return false;">←</a>
                    <h2 id="calendarTitle"><?= $months_ru[(int)$month] ?> <?= $year ?></h2>
                    <a href="#" class="calendar-nav" onclick="changeMonth(1); return false;">→</a>
                </div>
                
                <div class="calendar-grid" id="calendarGrid">
                    <div class="calendar-day-name">Пн</div>
                    <div class="calendar-day-name">Вт</div>
                    <div class="calendar-day-name">Ср</div>
                    <div class="calendar-day-name">Чт</div>
                    <div class="calendar-day-name">Пт</div>
                    <div class="calendar-day-name">Сб</div>
                    <div class="calendar-day-name">Вс</div>
                    
                    <?php for ($i = 1; $i < $start_day; $i++): ?>
                        <div class="calendar-day calendar-day-empty"></div>
                    <?php endfor; ?>
                    
                    <?php for ($day = 1; $day <= $days_in_month; $day++): 
                        $date_str = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                        $is_visited = in_array($date_str, $visit_dates);
                        $is_booked = in_array($date_str, $booking_dates);
                        
                        $css_class = '';
                        if ($is_visited) {
                            $css_class = 'calendar-day-visited';
                        } elseif ($is_booked) {
                            $css_class = 'calendar-day-booked';
                        }
                    ?>
                        <div class="calendar-day <?= $css_class ?>">
                            <?= $day ?>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
            
        </div>
    </div>
</div>