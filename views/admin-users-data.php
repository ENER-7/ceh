<?php
$pdo = getPDO();

$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? 'all';

$sql = "SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (u.last_name LIKE ? OR u.first_name LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%"]);
}

if ($filter === 'blocked') {
    $sql .= " AND u.status = 'Заблокирован'";
} elseif ($filter === 'active') {
    $sql .= " AND u.status = 'Активен'";
}

$sql .= " ORDER BY u.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

if (empty($users)): ?>
    <p class="empty-text">Пользователей не найдено.</p>
<?php else: ?>
    <?php foreach ($users as $user): ?>
    <div class="user-card <?= $user['status'] === 'Заблокирован' ? 'user-blocked' : '' ?>">
        <div class="user-card-main">
            <div class="user-avatar-wrap">
                <img src="/img/<?= $user['photo'] ?: 'avatar-default.png' ?>" alt="" class="user-card-avatar">
            </div>
            <div class="user-card-info">
                <p class="user-card-name"><?= htmlspecialchars($user['last_name'] . ' ' . $user['first_name']) ?></p>
                <p class="user-card-phone"><?= htmlspecialchars($user['phone']) ?></p>
                <p class="user-card-email"><?= htmlspecialchars($user['email'] ?? '—') ?></p>
            </div>
            <div class="user-card-role">
                <span class="user-role-badge"><?= $user['role_name'] ?></span>
                <span class="user-status-badge <?= $user['status'] === 'Активен' ? 'status-active' : 'status-blocked' ?>"><?= $user['status'] ?></span>
            </div>
        </div>
        <div class="user-card-actions">
            <a href="/?page=admin-user-edit&id=<?= $user['id'] ?>" class="btn btn-outline btn-sm">Редактировать</a>
            <?php if ($user['status'] === 'Активен'): ?>
                <a href="/?page=admin-users&search=<?= urlencode($search) ?>&filter=<?= $filter ?>&block=<?= $user['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('Заблокировать?')">Блокировать</a>
            <?php else: ?>
                <a href="/?page=admin-users&search=<?= urlencode($search) ?>&filter=<?= $filter ?>&unblock=<?= $user['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('Разблокировать?')">Разблокировать</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>