<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$page = $_GET['page'] ?? 'home';

// Обработчик обновления капчи
if ($page === 'refresh-captcha') {
    $_SESSION['captcha_code'] = rand(100, 999);
    header('Content-Type: application/json');
    echo json_encode(['code' => $_SESSION['captcha_code']]);
    exit;
}

// AJAX для календаря
if ($page === 'calendar-data') {
    if (!isset($_SESSION['user_id'])) {
        header('Content-Type: application/json');
        echo json_encode([]);
        exit;
    }
    
    $month = $_GET['month'] ?? date('m');
    $year = $_GET['year'] ?? date('Y');
    
    $first_day = mktime(0, 0, 0, $month, 1, $year);
    $days_in_month = date('t', $first_day);
    $start_day = date('N', $first_day);
    
    $pdo = getPDO();
    $stmt = $pdo->prepare("
        SELECT DISTINCT DATE(start_time) AS visit_date 
        FROM visit_history 
        WHERE visitor_id = ? 
        AND MONTH(start_time) = ? 
        AND YEAR(start_time) = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $month, $year]);
    $visit_dates = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    header('Content-Type: application/json');
    echo json_encode([
        'month' => (int)$month,
        'year' => (int)$year,
        'daysInMonth' => $days_in_month,
        'startDay' => $start_day,
        'visitDates' => $visit_dates
    ]);
    exit;
}

// AJAX

// AJAX для тренировок (фильтрация)
if ($page === 'schedule-data') {
    require_once __DIR__ . '/../views/schedule-data.php';
    exit;
}

// ДДоп услуги
if ($page === 'services-data') {
    require_once __DIR__ . '/../views/services-data.php';
    exit;
}

// Поиск клиента по данным в выдаче абониментов 
if ($page === 'search-clients') {
    require_once __DIR__ . '/../views/search-clients.php';
    exit;
}

// Поиск клиента по данным в дополнении паспортов
if ($page === 'search-passport') {
    require_once __DIR__ . '/../views/search-passport.php';
    exit;
}

// Поиск клиента 
if ($page === 'admin-users-data') {
    require_once __DIR__ . '/../views/admin-users-data.php';
    exit;
}
// Поиск инвенторя
if ($page === 'inventory-data') {
    require_once __DIR__ . '/../views/inventory-data.php';
    exit;
}
if ($page === 'inventory-repair-data') {
    require_once __DIR__ . '/../views/inventory-repair-data.php';
    exit;
}

// Запись на тренеровку
if ($page === 'quick-book') {
    require_once __DIR__ . '/../views/quick-book.php';
    exit;
}

if ($page === 'schedule-data-trainer') {
    require_once __DIR__ . '/../views/schedule-data-trainer.php';
    exit;
}

// Подключаем шапку
require_once __DIR__ . '/../views/header.php';

// Подключаем нужную страницу
$allowed = ['home', 'register', 'login', 'quick-book', 'profile', 'logout', 'abonements', 'trainers', 'schedule-trainer', 'schedule-data-trainer','book', 'trainer', 'reviews', 'contacts', 'schedule', 'edit-profile', 'book', 'services', 'services-data', 'admin', 'admin-users', 'admin-abonements', 'admin-trainers', 'admin-schedule', 'admin-inventory', 'admin-messages', 'my-trainings', 'add-training', 'edit-training', 'issue-abonement', 'register-user', 'fill-passport', 'attendance', 'announcements-manage', 'manager-schedule', 'manager-add-training', 'manager-schedule', 'manager-add-training', 'admin-reviews', 'admin-messages', 'admin-inventory', 'admin-abonements', 'admin-abonement-edit', 'admin-messages', 'admin-user-edit', 'admin-users-data', 'admin-inventory', 'admin-inventory-add', 'inventory-data', 'inventory-repair-data', 'admin-services', 'admin-service-edit'];
if (in_array($page, $allowed)) {
    require_once __DIR__ . '/../views/' . $page . '.php';
} else {
    echo "<div class='container'><h1>Страница не найдена</h1></div>";
}

// Подключаем подвал
require_once __DIR__ . '/../views/footer.php';
?>