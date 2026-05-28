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

// Отметить как прочитанное
if (isset($_GET['read'])) {
    $stmt = $pdo->prepare("UPDATE contact_messages SET status = 'Прочитано', read_by = ? WHERE id = ?");
    $stmt->execute([$_SESSION['user_id'], $_GET['read']]);
}

// Получаем заявки
$messages = $pdo->query("
    SELECT cm.*, u.first_name, u.last_name 
    FROM contact_messages cm 
    LEFT JOIN users u ON cm.read_by = u.id 
    ORDER BY cm.status ASC, cm.created_at DESC
")->fetchAll();
?>

<div class="container">
    <h1>Заявки с сайта</h1>
    
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto;">
        <h2>Все заявки (<?= count($messages) ?>)</h2>
        
        <?php if (empty($messages)): ?>
            <p class="empty-text">Заявок нет.</p>
        <?php else: ?>
            <?php foreach ($messages as $msg): ?>
            <div class="message-card <?= $msg['status'] === 'Новое' ? 'message-new' : '' ?>">
                <div class="message-header">
                    <div>
                        <p class="message-name"><?= htmlspecialchars($msg['name']) ?></p>
                        <p class="message-phone"><?= htmlspecialchars($msg['phone']) ?></p>
                        <p class="message-date"><?= date('d.m.Y H:i', strtotime($msg['created_at'])) ?></p>
                    </div>
                    <span class="message-status <?= $msg['status'] === 'Новое' ? 'status-active' : '' ?>"><?= $msg['status'] ?></span>
                </div>
                <p class="message-text"><?= htmlspecialchars($msg['message']) ?></p>
                <div class="message-footer">
                    <?php if ($msg['read_by']): ?>
                        <span class="message-readby">Прочитано: <?= htmlspecialchars($msg['first_name'] . ' ' . $msg['last_name']) ?></span>
                    <?php endif; ?>
                    <?php if ($msg['status'] === 'Новое'): ?>
                        <a href="/?page=admin-messages&read=<?= $msg['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('Вы уверены, что хотите отметить заявку как прочитанную?')">Прочитано</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>