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

$success = '';
$error = '';

// Архивирование / восстановление
if (isset($_GET['archive'])) {
    $stmt = $pdo->prepare("UPDATE abonements SET status = 'Архивный' WHERE id = ?");
    $stmt->execute([$_GET['archive']]);
    $success = 'Абонемент перемещён в архив!';
}
if (isset($_GET['unarchive'])) {
    $stmt = $pdo->prepare("UPDATE abonements SET status = 'Доступен' WHERE id = ?");
    $stmt->execute([$_GET['unarchive']]);
    $success = 'Абонемент восстановлен!';
}

// Создание
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? 0;
    $validity_period = $_POST['validity_period'] ?? 30;
    $count_sessions = $_POST['count_sessions'] ?? null;
    $count_sessions_coach = $_POST['count_sessions_coach'] ?? 0;
    $status = $_POST['status'] ?? 'Доступен';
    
    if (empty($name)) {
        $error = 'Введите название абонемента';
    } else {
        $stmt = $pdo->prepare("INSERT INTO abonements (name, description, price, validity_period, count_sessions, count_sessions_coach, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $validity_period, $count_sessions ?: null, $count_sessions_coach, $status]);
        $success = 'Абонемент создан!';
    }
}

// Активные
$active = $pdo->query("SELECT * FROM abonements WHERE status = 'Доступен' ORDER BY name")->fetchAll();
// Архивные
$archived = $pdo->query("SELECT * FROM abonements WHERE status = 'Архивный' ORDER BY name")->fetchAll();
?>

<div class="container">
    <h1>Управление абонементами</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <!-- Форма создания -->
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto 30px;">
        <h2>Новый абонемент</h2>
        <form method="POST">
            <div class="form-group">
                <label>Название</label>
                <input type="text" name="name" required placeholder="Например: Безлимит на месяц">
            </div>
            
            <div class="form-group">
                <label>Описание</label>
                <textarea name="description" rows="3"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Цена (₽)</label>
                    <input type="number" name="price" min="0" step="100" value="0">
                </div>
                <div class="form-group form-group-half">
                    <label>Срок (дней)</label>
                    <input type="number" name="validity_period" min="1" value="30">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Занятий (пусто = безлимит)</label>
                    <input type="number" name="count_sessions" min="0">
                </div>
                <div class="form-group form-group-half">
                    <label>С тренером</label>
                    <input type="number" name="count_sessions_coach" min="0" value="0">
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Создать абонемент</button>
        </form>
    </div>
    
    <!-- Активные -->
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto 30px;">
        <h2>Активные (<?= count($active) ?>)</h2>
        <?php if (empty($active)): ?>
            <p class="empty-text">Нет активных абонементов.</p>
        <?php else: ?>
            <?php foreach ($active as $a): ?>
            <div class="passport-row">
                <div>
                    <p style="color: #EBEBEB; font-weight: 600;"><?= htmlspecialchars($a['name']) ?></p>
                    <p style="color: #838383; font-size: 13px;"><?= number_format($a['price'], 0, ',', ' ') ?> ₽ • <?= $a['validity_period'] ?> дн.</p>
                </div>
                <div style="display: flex; gap: 8px;">
                    <a href="/?page=admin-abonement-edit&id=<?= $a['id'] ?>" class="btn btn-outline btn-sm">Изменить</a>
                    <a href="/?page=admin-abonements&archive=<?= $a['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('В архив?')">Архивировать</a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Архив -->
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto; opacity: 0.7;">
        <h2>Архив (<?= count($archived) ?>)</h2>
        <?php if (empty($archived)): ?>
            <p class="empty-text">Архив пуст.</p>
        <?php else: ?>
            <?php foreach ($archived as $a): ?>
            <div class="passport-row">
                <div>
                    <p style="color: #EBEBEB; font-weight: 600;"><?= htmlspecialchars($a['name']) ?></p>
                    <p style="color: #838383; font-size: 13px;"><?= number_format($a['price'], 0, ',', ' ') ?> ₽</p>
                </div>
                <div style="display: flex; gap: 8px;">
                    <a href="/?page=admin-abonements&unarchive=<?= $a['id'] ?>" class="btn btn-outline btn-sm">↩</a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>