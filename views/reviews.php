<?php
$pdo = getPDO();
$success = '';
$error = '';

// Обработка отправки отзыва
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $text = trim($_POST['text'] ?? '');
    $rating = $_POST['rating'] ?? 0;
    
    if (empty($text) || $rating < 1 || $rating > 5) {
        $error = 'Заполните все поля';
    } else {
        $stmt = $pdo->prepare("INSERT INTO reviews (client_id, text, rating, created_at, status) VALUES (?, ?, ?, NOW(), 'На модерации')");
        $stmt->execute([$_SESSION['user_id'], $text, $rating]);
        $success = 'Ваш отзыв отправлен на модерацию!';
        $_POST = [];
    }
}

// Опубликованные отзывы
$stmt = $pdo->query("
    SELECT r.*, u.first_name, u.last_name, u.photo, u.date_registration 
    FROM reviews r 
    JOIN users u ON r.client_id = u.id 
    WHERE r.status = 'Опубликован' 
    ORDER BY r.created_at DESC
");
$reviews = $stmt->fetchAll();
?>

<div class="page-hero page-hero-reviews">
    <div class="container">
        <h1>Отзывы</h1>
        <p>Каждый отзыв — это история успеха, написанная вами. Мы гордимся результатами наших клиентов и благодарны за доверие.</p>
    </div>
</div>

<div class="container">
    <!-- Форма для авторизованных -->
    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="review-form-block">
        <h2>Оставить отзыв</h2>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if (!$success): ?>
        <form method="POST" class="review-form">
            <div class="form-group">
                <label>Ваш отзыв</label>
                <textarea name="text" rows="4" maxlength="1900" required placeholder="Напишите, что вам понравилось..."><?= htmlspecialchars($_POST['text'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Оценка</label>
                <div class="rating-select">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input type="radio" name="rating" value="<?= $i ?>" id="star<?= $i ?>" <?= (isset($_POST['rating']) && $_POST['rating'] == $i) ? 'checked' : '' ?>>
                    <label for="star<?= $i ?>">★</label>
                    <?php endfor; ?>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Отправить отзыв</button>
        </form>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="review-login-hint">
        <p>Чтобы оставить отзыв, <a href="/?page=login">войдите</a> или <a href="/?page=register">зарегистрируйтесь</a>.</p>
    </div>
    <?php endif; ?>
    
    <!-- Список отзывов -->
    <div class="reviews-list">
        <?php if (empty($reviews)): ?>
            <p class="no-reviews">Пока нет опубликованных отзывов.</p>
        <?php else: ?>
            <?php foreach ($reviews as $review): 
                $months = (new DateTime($review['date_registration']))->diff(new DateTime());
                $years = $months->y;
                $monthsText = $months->m;
            ?>
            <div class="review-list-card">
                <div class="review-list-text">
                    <p>«<?= htmlspecialchars($review['text']) ?>»</p>
                </div>
                <div class="review-list-bottom">
                    <div class="review-user">
                        <div class="review-avatar">
                            <img src="/img/<?= $review['photo'] ?: 'avatar-default.png' ?>" alt="<?= htmlspecialchars($review['first_name']) ?>">
                        </div>
                        <div class="review-user-info">
                            <p class="review-name"><?= htmlspecialchars($review['first_name'] . ' ' . $review['last_name']) ?></p>
                            <p class="review-months">С нами <?= $years > 0 ? $years . ' год' : $monthsText . ' мес.' ?></p>
                        </div>
                    </div>
                    <div class="review-rating-block">
                        <span class="review-rating-value"><?= $review['rating'] ?></span>
                        <span class="review-star">★</span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>