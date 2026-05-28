<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /?page=login');
    exit;
}

$pdo = getPDO();

$stmt = $pdo->prepare("SELECT r.name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$role = $stmt->fetchColumn();

if (!in_array($role, ['Менеджер', 'Администратор', 'Тренер'])) {
    echo "<div class='container'><h1>Доступ запрещён</h1></div>";
    return;
}

$success = '';
$error = '';

// Деактивация
if (isset($_GET['deactivate'])) {
    $stmt = $pdo->prepare("UPDATE announcements SET status = 'Отменено', expiry_date = CURDATE() WHERE id = ?");
    $stmt->execute([$_GET['deactivate']]);
}

// Добавление
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $target = $_POST['target'] ?? 'Всем';
    $status = $_POST['status'] ?? 'Опубликовано';
    $expiry_date = trim($_POST['expiry_date'] ?? '');
    $publish_date = trim($_POST['publish_date'] ?? '');
    
    if (empty($title) || empty($content)) {
        $error = 'Заполните заголовок и текст';
    } elseif (!empty($publish_date) && $publish_date < date('Y-m-d')) {
        $error = 'Дата публикации не может быть в прошлом';
    } elseif (!empty($expiry_date) && $expiry_date < date('Y-m-d')) {
        $error = 'Дата окончания не может быть в прошлом';
    } elseif (!empty($publish_date) && !empty($expiry_date) && $expiry_date < $publish_date) {
        $error = 'Дата окончания не может быть раньше даты публикации';
    } else {
        if ($status === 'Опубликовано') {
            $final_publish = 'NOW()';
        } else {
            $final_publish = !empty($publish_date) ? "'$publish_date'" : 'NOW()';
        }
        
        $stmt = $pdo->prepare("INSERT INTO announcements (title, content, target_audience, publish_date, expiry_date, status, created_by, created_at) VALUES (?, ?, ?, $final_publish, ?, ?, ?, NOW())");
        $stmt->execute([$title, $content, $target, $expiry_date ?: null, $status, $_SESSION['user_id']]);
    }
}

// Активные объявления
$announcements = $pdo->query("SELECT * FROM announcements WHERE status = 'Опубликовано' ORDER BY created_at DESC")->fetchAll();
?>

<div class="container">
    <h1>Управление объявлениями</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto 30px;">
        <h2>Новое объявление</h2>
        <form method="POST">
            <div class="form-group">
                <label>Заголовок</label>
                <input type="text" maxlength="190" name="title" required placeholder="Например: Изменение в расписании">
            </div>
            
            <div class="form-group">
                <label>Текст</label>
                <textarea name="content" maxlength="600" rows="4" required placeholder="Текст объявления..."></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Кому</label>
                    <select name="target">
                        <option value="Всем">Всем</option>
                        <option value="Клиентам">Клиентам</option>
                        <option value="Тренерам">Тренерам</option>
                    </select>
                </div>
                <div class="form-group form-group-half">
                    <label>Статус</label>
                    <select name="status" id="announceStatus">
                        <option value="Опубликовано">Опубликовать сейчас</option>
                        <option value="Запланировано">Запланировать</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group" id="publishDateGroup" style="display: none;">
                <label>Дата публикации</label>
                <input type="date" name="publish_date" id="publishDate" min="<?= date('Y-m-d') ?>">
            </div>
            
            <div class="form-group">
                <label>Дата окончания (необязательно)</label>
                <input type="date" name="expiry_date" id="expiryDate" min="<?= date('Y-m-d') ?>">
            </div>
            
            <button type="submit" class="btn btn-primary">Добавить объявление</button>
        </form>
    </div>
    
    <!-- Активные объявления -->
    <div class="announcements-active">
        <h2>Активные объявления (<?= count($announcements) ?>)</h2>
        
        <?php if (empty($announcements)): ?>
            <p class="empty-text">Нет активных объявлений.</p>
        <?php else: ?>
            <div class="announcements-grid">
                <?php foreach ($announcements as $ann): ?>
                <div class="announcement-active-card">
                    <div class="announcement-active-header">
                        <h3><?= htmlspecialchars($ann['title']) ?></h3>
                        <a href="/?page=announcements-manage&deactivate=<?= $ann['id'] ?>" class="deactivate-btn" title="Деактивировать" onclick="return confirm('Деактивировать объявление?')">✕</a>
                    </div>
                    <p class="announcement-active-text"><?= htmlspecialchars($ann['content']) ?></p>
                    <div class="announcement-active-meta">
                        <span class="announcement-target"><?= $ann['target_audience'] ?></span>
                        <span class="announcement-dates">
                            с <?= date('d.m.Y', strtotime($ann['publish_date'])) ?>
                            <?php if ($ann['expiry_date']): ?> - до <?= date('d.m.Y', strtotime($ann['expiry_date'])) ?><?php endif; ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('announceStatus').addEventListener('change', function() {
    document.getElementById('publishDateGroup').style.display = this.value === 'Запланировано' ? 'block' : 'none';
});
</script>