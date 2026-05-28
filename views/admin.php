<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /?page=login');
    exit;
}

$pdo = getPDO();

$stmt = $pdo->prepare("SELECT r.name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$role = $stmt->fetchColumn();

if ($role !== 'Администратор') {
    echo "<div class='container'><h1>Доступ запрещён</h1></div>";
    return;
}

// Статистика
$users_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$clients_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 1")->fetchColumn();
$trainers_count = $pdo->query("SELECT COUNT(*) FROM trainers")->fetchColumn();
$abonements_active = $pdo->query("SELECT COUNT(*) FROM abonements WHERE status = 'Доступен'")->fetchColumn();
$bookings_today = $pdo->query("SELECT COUNT(*) FROM training_bookings WHERE DATE(booking_date) = CURDATE()")->fetchColumn();
$visits_today = $pdo->query("SELECT COUNT(*) FROM visit_history WHERE DATE(start_time) = CURDATE()")->fetchColumn();
$reviews_pending = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'На модерации'")->fetchColumn();
$messages_new = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'Новое'")->fetchColumn();
?>

<div class="container">
    <h1>Панель администратора</h1>
    
    <!-- Статистика -->
    <div class="admin-stats-grid">
        <div class="admin-stat-card">
            <div class="stat-number"><?= $users_count ?></div>
            <div class="stat-label">Всего пользователей</div>
            <div class="stat-detail"><?= $clients_count ?> клиентов</div>
        </div>
        
        <div class="admin-stat-card">
            <div class="stat-number"><?= $trainers_count ?></div>
            <div class="stat-label">Тренеров</div>
        </div>
        
        <div class="admin-stat-card">
            <div class="stat-number"><?= $abonements_active ?></div>
            <div class="stat-label">Активных абонементов</div>
        </div>
        
        <div class="admin-stat-card">
            <div class="stat-number"><?= $bookings_today ?></div>
            <div class="stat-label">Записей сегодня</div>
            <div class="stat-detail"><?= $visits_today ?> посещений</div>
        </div>
        
        <div class="admin-stat-card">
            <div class="stat-number"><?= $reviews_pending ?></div>
            <div class="stat-label">Отзывов на модерации</div>
        </div>
        
        <div class="admin-stat-card">
            <div class="stat-number"><?= $messages_new ?></div>
            <div class="stat-label">Новых заявок</div>
        </div>
    </div>
    
    <!-- Меню -->
    <h2 style="margin: 40px 0 25px; color: #EBEBEB;">Управление</h2>
    <div class="admin-menu-grid">
        <a href="/?page=admin-users" class="admin-menu-card">
            <span class="admin-menu-title">Пользователи</span>
            <span class="admin-menu-desc">Управление, блокировка, удаление</span>
        </a>
        
        <a href="/?page=admin-abonements" class="admin-menu-card">
            <span class="admin-menu-title">Абонементы</span>
            <span class="admin-menu-desc">Добавление, редактирование тарифов</span>
        </a>
        
        <a href="/?page=manager-schedule" class="admin-menu-card">
            <span class="admin-menu-title">Тренировки</span>
            <span class="admin-menu-desc">Управление расписанием</span>
        </a>
        
        <a href="/?page=admin-inventory" class="admin-menu-card">
            <span class="admin-menu-title">Инвентарь</span>
            <span class="admin-menu-desc">Учёт оборудования</span>
        </a>
        
        <a href="/?page=admin-reviews" class="admin-menu-card">
            <span class="admin-menu-title">Отзывы</span>
            <span class="admin-menu-desc">Модерация отзывов</span>
        </a>
        
        <a href="/?page=admin-messages" class="admin-menu-card">
            <span class="admin-menu-title">Заявки</span>
            <span class="admin-menu-desc">Сообщения от клиентов</span>
        </a>
        
        <a href="/?page=announcements-manage" class="admin-menu-card">
            <span class="admin-menu-title">Объявления</span>
            <span class="admin-menu-desc">Управление новостями</span>
        </a>
        
        <a href="/?page=fill-passport" class="admin-menu-card">
            <span class="admin-menu-title">Паспорта</span>
            <span class="admin-menu-desc">Заполнение данных + подарки</span>
        </a>

        <a href="/?page=admin-services" class="admin-menu-card">
            <span class="admin-menu-title">Доп. услуги</span>
            <span class="admin-menu-desc">Управление дополнительными услугами</span>
        </a>
    </div>
</div>