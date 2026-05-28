<?php
$id = $_GET['id'] ?? 0;
$pdo = getPDO();

$stmt = $pdo->prepare("
    SELECT u.first_name, u.last_name, u.photo, t.specialization, t.experience, t.short_desc, t.full_desc, t.achievements 
    FROM trainers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.id = ?
");
$stmt->execute([$id]);
$trainer = $stmt->fetch();

if (!$trainer) {
    echo "<div class='container'><h1>Тренер не найден</h1></div>";
    return;
}
?>

<div class="container">
    <div class="trainer-full">        
        <div class="trainer-full-card">
            <div class="trainer-full-photo">
                <img src="/img/<?= $trainer['photo'] ?: 'trainer-default.png' ?>" alt="<?= htmlspecialchars($trainer['first_name'] . ' ' . $trainer['last_name']) ?>">
            </div>
            <div class="trainer-full-info">
                <h1><?= htmlspecialchars($trainer['first_name'] . ' ' . $trainer['last_name']) ?></h1>
                <p class="trainer-specialization"><?= htmlspecialchars($trainer['specialization']) ?></p>
                <p class="trainer-experience">Стаж: <?= $trainer['experience'] ?> лет</p>
                <div class="trainer-full-desc">
                    <p><?= nl2br(htmlspecialchars($trainer['full_desc'] ?: $trainer['short_desc'])) ?></p>
                </div>
                <?php if ($trainer['achievements']): ?>
                <div class="trainer-full-achievements">
                    <h3>Достижения</h3>
                    <p><?= nl2br(htmlspecialchars($trainer['achievements'])) ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>