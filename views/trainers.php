<?php
$pdo = getPDO();
$stmt = $pdo->query("
    SELECT t.id AS trainer_id, u.first_name, u.last_name, u.photo, t.specialization, t.experience, t.short_desc, t.full_desc, t.achievements 
    FROM trainers t 
    JOIN users u ON t.user_id = u.id 
    WHERE u.status = 'Активен'
");
$trainers = $stmt->fetchAll();
?>

<div class="container">
    <h1>Наши тренеры</h1>
    <p class="section-subtitle">*Чтобы узнать подробнее нажмите на тренера</p>
    
    <div class="trainers-grid">
        <?php foreach ($trainers as $trainer): ?>
        <a href="/?page=trainer&id=<?= $trainer['trainer_id'] ?>" class="trainer-card-link">
            <div class="trainer-card">
                <div class="trainer-photo">
                    <img src="/img/<?= $trainer['photo'] ?: 'trainer-default.png' ?>" alt="<?= htmlspecialchars($trainer['first_name'] . ' ' . $trainer['last_name']) ?>">
                </div>
                <div class="trainer-info">
                    <h3><?= htmlspecialchars($trainer['first_name'] . ' ' . $trainer['last_name']) ?></h3>
                    <p class="trainer-specialization"><?= htmlspecialchars($trainer['specialization']) ?></p>
                    <p class="trainer-experience">Стаж: <?= $trainer['experience'] ?> лет</p>
                    <p class="trainer-desc"><?= htmlspecialchars($trainer['short_desc']) ?></p>
                    <?php if ($trainer['achievements']): ?>
                    <div class="trainer-achievements">
                        <strong>Достижения:</strong>
                        <p><?= htmlspecialchars($trainer['achievements']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>