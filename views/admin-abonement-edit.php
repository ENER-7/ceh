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

$id = $_GET['id'] ?? 0;
$success = '';
$error = '';

$stmt = $pdo->prepare("SELECT * FROM abonements WHERE id = ?");
$stmt->execute([$id]);
$abonement = $stmt->fetch();

if (!$abonement) {
    echo "<div class='container'><h1>Абонемент не найден</h1></div>";
    return;
}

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
        $stmt = $pdo->prepare("UPDATE abonements SET name=?, description=?, price=?, validity_period=?, count_sessions=?, count_sessions_coach=?, status=? WHERE id=?");
        $stmt->execute([$name, $description, $price, $validity_period, $count_sessions ?: null, $count_sessions_coach, $status, $id]);
        $success = 'Абонемент обновлён!';
        
        $stmt = $pdo->prepare("SELECT * FROM abonements WHERE id = ?");
        $stmt->execute([$id]);
        $abonement = $stmt->fetch();
    }
}
?>

<div class="container">
    <h1>Редактирование абонемента</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto;">
        <h2><?= htmlspecialchars($abonement['name']) ?></h2>
        <form method="POST">
            <div class="form-group">
                <label>Название</label>
                <input type="text" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? $abonement['name']) ?>">
            </div>
            
            <div class="form-group">
                <label>Описание</label>
                <textarea name="description" rows="3"><?= htmlspecialchars($_POST['description'] ?? $abonement['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Цена (₽)</label>
                    <input type="number" name="price" min="0" step="100" value="<?= htmlspecialchars($_POST['price'] ?? $abonement['price']) ?>">
                </div>
                <div class="form-group form-group-half">
                    <label>Срок (дней)</label>
                    <input type="number" name="validity_period" min="1" value="<?= htmlspecialchars($_POST['validity_period'] ?? $abonement['validity_period']) ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Занятий (пусто = безлимит)</label>
                    <input type="number" name="count_sessions" min="0" value="<?= htmlspecialchars($_POST['count_sessions'] ?? $abonement['count_sessions'] ?? '') ?>">
                </div>
                <div class="form-group form-group-half">
                    <label>С тренером</label>
                    <input type="number" name="count_sessions_coach" min="0" value="<?= htmlspecialchars($_POST['count_sessions_coach'] ?? $abonement['count_sessions_coach'] ?? '0') ?>">
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Сохранить изменения</button>
        </form>
    </div>
</div>