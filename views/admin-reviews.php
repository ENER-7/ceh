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

// Действия
if (isset($_GET['approve'])) {
    $stmt = $pdo->prepare("UPDATE reviews SET status = 'Опубликован' WHERE id = ?");
    $stmt->execute([$_GET['approve']]);
}
if (isset($_GET['reject'])) {
    $stmt = $pdo->prepare("UPDATE reviews SET status = 'Отклонен' WHERE id = ?");
    $stmt->execute([$_GET['reject']]);
}
if (isset($_GET['private'])) {
    $stmt = $pdo->prepare("UPDATE reviews SET status = 'Оставлен не публично' WHERE id = ?");
    $stmt->execute([$_GET['private']]);
}
if (isset($_GET['make_public'])) {
    $stmt = $pdo->prepare("UPDATE reviews SET status = 'Опубликован' WHERE id = ?");
    $stmt->execute([$_GET['make_public']]);
}

// Статистика
$total = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status IN ('Опубликован', 'На модерации', 'Оставлен не публично')")->fetchColumn();
$avg_rating = $pdo->query("SELECT ROUND(AVG(rating), 1) FROM reviews WHERE status = 'Опубликован'")->fetchColumn();
$pending = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'На модерации'")->fetchColumn();

// На модерации
$pending_reviews = $pdo->query("
    SELECT r.*, u.first_name, u.last_name 
    FROM reviews r 
    JOIN users u ON r.client_id = u.id 
    WHERE r.status = 'На модерации' 
    ORDER BY r.created_at DESC
")->fetchAll();

// Опубликованные
$published = $pdo->query("
    SELECT r.*, u.first_name, u.last_name 
    FROM reviews r 
    JOIN users u ON r.client_id = u.id 
    WHERE r.status = 'Опубликован' 
    ORDER BY r.created_at DESC
")->fetchAll();

// Не публичные
$private = $pdo->query("
    SELECT r.*, u.first_name, u.last_name 
    FROM reviews r 
    JOIN users u ON r.client_id = u.id 
    WHERE r.status = 'Оставлен не публично' 
    ORDER BY r.created_at DESC
")->fetchAll();
?>

<div class="container">
    <h1>Модерация отзывов</h1>
    
    <!-- Статистика -->
    <div class="reviews-stats">
        <div class="reviews-stat-card">
            <span class="stat-number"><?= $total ?></span>
            <span class="stat-label">всего отзывов</span>
        </div>
        <div class="reviews-stat-card">
            <span class="stat-number"><?= $avg_rating ?: '—' ?></span>
            <span class="stat-label">средняя оценка</span>
        </div>
        
    </div>

    <div class="reviews-stats">
        <div class="reviews-stat-card">
            <span class="stat-number" style="color: #D1261C;"><?= $pending ?></span>
            <span class="stat-label">на модерации</span>
        </div>
    </div>
    
    <!-- На модерации -->
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto 30px;">
        <h2>На модерации (<?= count($pending_reviews) ?>)</h2>
        <?php if (empty($pending_reviews)): ?>
            <p class="empty-text">Все отзывы обработаны!</p>
        <?php else: ?>
            <?php foreach ($pending_reviews as $review): ?>
            <div class="review-mod-card">
                <div class="review-mod-header">
                    <div>
                        <p class="review-mod-name"><?= htmlspecialchars($review['first_name'] . ' ' . $review['last_name']) ?></p>
                        <div class="review-mod-stars"><?= str_repeat('★', $review['rating']) ?><?= str_repeat('☆', 5 - $review['rating']) ?></div>
                    </div>
                    <span class="review-mod-date"><?= date('d.m.Y', strtotime($review['created_at'])) ?></span>
                </div>
                <p class="review-mod-text"><?= htmlspecialchars($review['text']) ?></p>
                <div class="review-mod-actions">
                    <a href="/?page=admin-reviews&approve=<?= $review['id'] ?>" class="btn btn-primary btn-sm">Опубликовать</a>
                    <a href="/?page=admin-reviews&private=<?= $review['id'] ?>" class="btn btn-outline btn-sm">Не публично</a>
                    <a href="/?page=admin-reviews&reject=<?= $review['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('Отклонить?')">Отклонить</a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Опубликованные -->
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto 30px;">
        <h2>Опубликованные (<?= count($published) ?>)</h2>
        <?php if (empty($published)): ?>
            <p class="empty-text">Нет опубликованных отзывов.</p>
        <?php else: ?>
            <?php foreach ($published as $review): ?>
            <div class="review-mod-card review-mod-published">
                <div class="review-mod-header">
                    <div>
                        <p class="review-mod-name"><?= htmlspecialchars($review['first_name'] . ' ' . $review['last_name']) ?></p>
                        <div class="review-mod-stars"><?= str_repeat('★', $review['rating']) ?><?= str_repeat('☆', 5 - $review['rating']) ?></div>
                    </div>
                    <span class="review-mod-date"><?= date('d.m.Y', strtotime($review['created_at'])) ?></span>
                </div>
                <p class="review-mod-text"><?= htmlspecialchars($review['text']) ?></p>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Не публичные -->
    <?php if (!empty($private)): ?>
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto 30px; opacity: 0.85;">
        <h2>Не публичные (<?= count($private) ?>)</h2>
        <?php foreach ($private as $review): ?>
        <div class="review-mod-card review-mod-private">
            <div class="review-mod-header">
                <div>
                    <p class="review-mod-name"><?= htmlspecialchars($review['first_name'] . ' ' . $review['last_name']) ?></p>
                    <div class="review-mod-stars"><?= str_repeat('★', $review['rating']) ?><?= str_repeat('☆', 5 - $review['rating']) ?></div>
                </div>
                <span class="review-mod-date"><?= date('d.m.Y', strtotime($review['created_at'])) ?></span>
            </div>
            <p class="review-mod-text"><?= htmlspecialchars($review['text']) ?></p>
            <div class="review-mod-actions">
                <a href="/?page=admin-reviews&make_public=<?= $review['id'] ?>" class="btn btn-primary btn-sm">Сделать публичным</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>