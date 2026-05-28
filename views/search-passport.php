<?php
$pdo = getPDO();
$query = trim($_GET['q'] ?? '');

$stmt = $pdo->prepare("SELECT id, last_name, first_name, phone FROM users WHERE role_id = 1 AND (passport IS NULL OR passport = '') AND status = 'Активен' AND (phone LIKE ? OR last_name LIKE ? OR first_name LIKE ?) ORDER BY last_name LIMIT 10");
$stmt->execute(["%$query%", "%$query%", "%$query%"]);
$users = $stmt->fetchAll();

$gifts = $pdo->query("SELECT * FROM abonements WHERE name LIKE 'Подарок%' AND status = 'Архивный' ORDER BY name")->fetchAll();

if (empty($users)): ?>
    <p class="empty-text">Ничего не найдено.</p>
<?php else: ?>
    <?php foreach ($users as $user): ?>
    <form method="POST" class="passport-row">
        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
        
        <div class="passport-user-info">
            <span class="passport-user-name"><?= htmlspecialchars($user['last_name'] . ' ' . $user['first_name']) ?></span>
            <span class="passport-user-phone"><?= htmlspecialchars($user['phone']) ?></span>
        </div>
        
        <div class="passport-inputs">
            <input type="text" name="passport" placeholder="0000 000000" required class="passport-field">
            
            <select name="gift_id" class="gift-select">
                <option value="">Без подарка</option>
                <?php foreach ($gifts as $gift): ?>
                <option value="<?= $gift['id'] ?>"><?= htmlspecialchars($gift['name']) ?></option>
                <?php endforeach; ?>
            </select>
            
            <button type="submit" class="btn btn-primary btn-sm">Подтвердить</button>
        </div>
    </form>
    <?php endforeach; ?>
<?php endif; ?>