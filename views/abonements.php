<?php
$pdo = getPDO();
$stmt = $pdo->query("SELECT * FROM abonements WHERE status = 'Доступен'");
$abonements = $stmt->fetchAll();
?>

<div class="container">
    <h1>Абонементы</h1>
    <p class="section-subtitle">Выберите подходящий тариф и начните тренироваться уже сегодня</p>
    
    <div class="abonements-grid">
        <?php foreach ($abonements as $abonement): ?>
        <div class="abonement-card">
            <h3><?= htmlspecialchars($abonement['name']) ?></h3>
            <div class="price"><?= number_format($abonement['price'], 0, ',', ' ') ?> ₽</div>
            <p><?= htmlspecialchars($abonement['description']) ?></p>
            <ul class="abonement-details">
                <li>Срок действия: <?= $abonement['validity_period'] ?> дней</li>
                <li>
                    <?php if ($abonement['count_sessions']): ?>
                        Тренировок: <?= $abonement['count_sessions'] ?>
                    <?php else: ?>
                        Безлимитное количество занятий
                    <?php endif; ?>
                </li>
                <li>
                    <?php if ($abonement['count_sessions_coach']): ?>
                        С тренером: <?= $abonement['count_sessions_coach'] ?>
                    <?php else: ?>
                        Без персональных тренировок
                    <?php endif; ?>
                </li>
            </ul>
        </div>
        <?php endforeach; ?>
    </div>
</div>