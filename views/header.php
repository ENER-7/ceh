<?php
$user_role = '';
$user_name = '';
$user_photo = '';
if (isset($_SESSION['user_id'])) {
    $pdo_header = getPDO();
    $stmt = $pdo_header->prepare("SELECT u.first_name, u.last_name, u.photo, r.name AS role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
    if ($user_data) {
        $user_name = $user_data['first_name'] . ' ' . $user_data['last_name'];
        $user_role = $user_data['role_name'];
        $user_photo = $user_data['photo'] ?: 'avatar-default.png';
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="/img/logo.png" sizes = "32x32">
    <link rel="stylesheet" href="/style.css">
</head>
<body>
    <?php if (isset($_SESSION['show_announcement']) && $_SESSION['show_announcement']): ?>
    <?php
    $stmt_ann = $pdo_header->prepare("
        SELECT * FROM announcements 
        WHERE status = 'Опубликовано' 
        AND (target_audience = 'Всем' OR target_audience = ?)
        ORDER BY publish_date DESC LIMIT 1
    ");
    $target_aud = ($user_role === 'Тренер') ? 'Тренерам' : 'Клиентам';
    $stmt_ann->execute([$target_aud]);
    $announcement = $stmt_ann->fetch();
    $show_modal = $announcement ? true : false;
    $_SESSION['show_announcement'] = false;
    ?>

    <?php if ($show_modal): ?>
    <div class="modal-overlay" id="announcementModal">
        <div class="modal-box">
            <div class="modal-close" onclick="closeModal()">✕</div>
            <h3><?= htmlspecialchars($announcement['title']) ?></h3>
            <p><?= nl2br(htmlspecialchars($announcement['content'])) ?></p>
            <button class="btn btn-primary" onclick="closeModal()">Понятно</button>
        </div>
    </div>

    <script>
    function closeModal() {
        document.getElementById('announcementModal').style.display = 'none';
    }
    </script>
    <?php endif; ?>
    <?php endif; ?>
    
    <header class="header">
        <div class="container header-container">
            <div class="logo">
                <?php
                $home_link = '/';
                if (isset($user_role)) {
                    if ($user_role === 'Тренер') {
                        $home_link = '/?page=my-trainings';
                    } elseif ($user_role === 'Менеджер') {
                        $home_link = '/?page=manager-schedule';
                    } elseif ($user_role === 'Администратор') {
                        $home_link = '/?page=admin';
                    } else {
                        $home_link = '/?page=profile';
                    }
                }
                ?>
                <a href="<?= $home_link ?>"><img src="/img/logo.png" alt="ЦЕХ" class="logo-img"></a>
            </div>
            
            <!-- Бургер-кнопка -->
            <button class="burger-btn" onclick="toggleMenu()">
                <span></span>
                <span></span>
                <span></span>
            </button>
            
            <nav class="nav" id="mainNav">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="/">Главная</a>
                    <a href="/?page=schedule">Тренировки</a>
                    <a href="/?page=trainers">Тренера</a>
                    <a href="/?page=abonements">Абонементы</a>
                    <a href="/?page=reviews">Отзывы</a>
                    <a href="/?page=services">Доп услуги</a>
                    <a href="/?page=contacts">Контакты</a>
                <?php endif; ?>
                
                <?php if ($user_role === 'Пользователь'): ?>
                    <a href="/">Главная</a>
                    <a href="/?page=schedule">Тренировки</a>
                    <a href="/?page=trainers">Тренера</a>
                    <a href="/?page=abonements">Абонементы</a>
                    <a href="/?page=reviews">Отзывы</a>
                    <a href="/?page=services">Доп услуги</a>
                <?php endif; ?>
                
                <?php if ($user_role === 'Тренер'): ?>
                    <a href="/?page=schedule-trainer">Тренировки</a>
                    <a href="/?page=my-trainings">Мои тренировки</a>
                <?php endif; ?>
                
                <?php if ($user_role === 'Менеджер'): ?>
                    <a href="/?page=manager-schedule">Тренировки</a>
                    <a href="/?page=attendance">Посещаемость</a>
                    <a href="/?page=issue-abonement">Выдача</a>
                    <a href="/?page=register-user">Регистрация</a>
                    <a href="/?page=fill-passport">Паспорта</a>
                    <a href="/?page=announcements-manage">Объявления</a>
                <?php endif; ?>
                
                <?php if ($user_role === 'Администратор'): ?>
                    <a href="/?page=admin">Управление</a>
                <?php endif; ?>
            </nav>
            
            <div class="auth" id="mobileAuth">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($user_role === 'Администратор'): ?>
                        <a href="/?page=logout" class="btn btn-outline">Выйти</a>
                    <?php else: ?>
                        <a href="/?page=profile" class="user-block">
                            <span class="user-name"><?= htmlspecialchars($user_name) ?></span>
                            <div class="user-avatar-small">
                                <img src="/img/<?= $user_photo ?>" alt="<?= htmlspecialchars($user_name) ?>">
                            </div>
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="/?page=login" class="btn btn-outline">Вход</a>
                    <a href="/?page=register" class="btn btn-primary">Регистрация</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <main class="main">