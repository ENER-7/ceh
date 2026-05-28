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

// Действия
if (isset($_GET['repair'])) {
    $stmt = $pdo->prepare("UPDATE inventory SET status = 'В ремонте' WHERE id = ?");
    $stmt->execute([$_GET['repair']]);
}
if (isset($_GET['working'])) {
    $stmt = $pdo->prepare("UPDATE inventory SET status = 'Рабочий', last_date_check = CURDATE(), examiner = ? WHERE id = ?");
    $stmt->execute([$_SESSION['user_id'], $_GET['working']]);
}
if (isset($_GET['broken'])) {
    $stmt = $pdo->prepare("UPDATE inventory SET status = 'Сломан' WHERE id = ?");
    $stmt->execute([$_GET['broken']]);
}
if (isset($_GET['decommission'])) {
    $stmt = $pdo->prepare("UPDATE inventory SET is_decommissioned = TRUE WHERE id = ?");
    $stmt->execute([$_GET['decommission']]);
}
if (isset($_GET['restore'])) {
    $stmt = $pdo->prepare("UPDATE inventory SET status = 'Рабочий', is_decommissioned = FALSE WHERE id = ?");
    $stmt->execute([$_GET['restore']]);
}

// Категории
$categories = $pdo->query("SELECT * FROM inventory_categories ORDER BY name")->fetchAll();

// Инвентарь, требующий проверки
$needs_check = $pdo->query("
    SELECT i.*, ic.name AS category_name 
    FROM inventory i 
    JOIN inventory_categories ic ON i.category_id = ic.id 
    WHERE i.is_decommissioned = FALSE 
    AND i.last_date_check IS NOT NULL 
    AND i.check_interval_days IS NOT NULL 
    AND DATEDIFF(CURDATE(), i.last_date_check) >= i.check_interval_days 
    ORDER BY i.last_date_check ASC
")->fetchAll();
?>

<div class="container">
    <h1>Управление инвентарём</h1>
    
    <?php if (!empty($needs_check)): ?>
    <div class="inventory-alert">
        <h3>Требуется проверка (<?= count($needs_check) ?>)</h3>
        <div class="inventory-grid">
            <?php foreach ($needs_check as $item): ?>
            <div class="inventory-card">
                <div class="inventory-card-photo">
                    <?php if ($item['photo']): ?>
                        <img src="/img/inventory/<?= htmlspecialchars($item['photo']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                    <?php else: ?>
                        <img src="/img/inventory/def.png" alt="Нет фото" class="photo-placeholder">
                    <?php endif; ?>
                </div>
                <div class="inventory-card-body">
                    <?php if ($item['inventory_number']): ?>
                        <p class="inventory-card-number">№ <?= htmlspecialchars($item['inventory_number']) ?></p>
                    <?php endif; ?>
                    <p class="inventory-card-name"><?= htmlspecialchars($item['name']) ?></p>
                    <div class="inventory-card-meta">
                        <span class="inventory-card-category"><?= $item['category_name'] ?></span>
                        <span class="inventory-card-status status-broken">Проверка!</span>
                    </div>
                    <p class="inventory-card-date">Не проверялся <?= floor((time() - strtotime($item['last_date_check'])) / 86400) ?> дн.</p>
                    <div class="inventory-card-actions">
                        <a href="/?page=admin-inventory&working=<?= $item['id'] ?>" class="btn btn-primary btn-sm">Проверено</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Поиск и фильтры -->
    <div class="service-filters">
        <input type="text" id="inventorySearch" placeholder="Поиск по названию или инв. номеру..." class="service-search" autocomplete="off">
        <select id="inventoryCategory" class="service-select">
            <option value="">Все категории</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select id="inventoryStatus" class="service-select">
            <option value="">Все состояния</option>
            <option value="Рабочий">Рабочий</option>
            <option value="Сломан">Сломан</option>
            <option value="В ремонте">В ремонте</option>
        </select>
    </div>
    
    <!-- Список инвентаря -->
    <div id="inventoryList"></div>
    
    <!-- В ремонте -->
    <div class="edit-form-block" style="max-width: 100%; margin: 30px auto; opacity: 0.85;">
        <h2>В ремонте</h2>
        <div id="inventoryRepair"></div>
    </div>
    
    <!-- Кнопка добавления -->
    <a href="/?page=admin-inventory-add" class="fab-btn" title="Добавить инвентарь">+</a>
</div>

<script>
function loadInventory() {
    const search = document.getElementById('inventorySearch').value;
    const category = document.getElementById('inventoryCategory').value;
    const status = document.getElementById('inventoryStatus').value;
    
    fetch('/?page=inventory-data&search=' + encodeURIComponent(search) + '&category=' + category + '&status=' + status)
        .then(function(response) { return response.text(); })
        .then(function(html) {
            document.getElementById('inventoryList').innerHTML = html;
        });
}

function loadRepair() {
    fetch('/?page=inventory-repair-data')
        .then(function(response) { return response.text(); })
        .then(function(html) {
            document.getElementById('inventoryRepair').innerHTML = html;
        });
}

document.getElementById('inventorySearch').addEventListener('input', loadInventory);
document.getElementById('inventoryCategory').addEventListener('change', loadInventory);
document.getElementById('inventoryStatus').addEventListener('change', loadInventory);

loadInventory();
loadRepair();
</script>