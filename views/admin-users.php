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

$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? 'all';

// Блокировка / разблокировка
if (isset($_GET['block'])) {
    $stmt = $pdo->prepare("UPDATE users SET status = 'Заблокирован' WHERE id = ?");
    $stmt->execute([$_GET['block']]);
}
if (isset($_GET['unblock'])) {
    $stmt = $pdo->prepare("UPDATE users SET status = 'Активен' WHERE id = ?");
    $stmt->execute([$_GET['unblock']]);
}

// Строим запрос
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
?>

<div class="container">
    <h1>Управление пользователями</h1>
    
    <!-- Поиск и фильтр -->
    <form class="service-filters" method="GET">
        <input type="hidden" name="page" value="admin-users">
        <input type="text" id="userSearch" name="search" placeholder="Поиск по имени, телефону, почте..." value="<?= htmlspecialchars($search) ?>" class="service-search" autocomplete="off">
        <select name="filter" id="userFilter" class="service-select">
            <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Все</option>
            <option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Активные</option>
            <option value="blocked" <?= $filter === 'blocked' ? 'selected' : '' ?>>Заблокированные</option>
        </select>
    </form>
    
    <!-- Список -->
    <div class="users-list" id="usersList">
        <p class="empty-text">Загрузка...</p>
    </div>

    <script>
    function loadUsers() {
        const search = document.getElementById('userSearch').value;
        const filter = document.getElementById('userFilter').value;
        
        fetch('/?page=admin-users-data&search=' + encodeURIComponent(search) + '&filter=' + filter)
            .then(function(response) { return response.text(); })
            .then(function(html) {
                document.getElementById('usersList').innerHTML = html;
            });
    }

    document.getElementById('userSearch').addEventListener('input', loadUsers);
    document.getElementById('userFilter').addEventListener('change', loadUsers);

    loadUsers();
    </script>
</div>