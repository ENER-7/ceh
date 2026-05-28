<?php
$pdo = getPDO();

$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT i.*, ic.name AS category_name FROM inventory i JOIN inventory_categories ic ON i.category_id = ic.id WHERE i.is_decommissioned = FALSE";
$params = [];

if ($category_filter) {
    $sql .= " AND i.category_id = ?";
    $params[] = $category_filter;
}
if ($status_filter) {
    $sql .= " AND i.status = ?";
    $params[] = $status_filter;
}
if ($search) {
    $sql .= " AND (i.name LIKE ? OR i.inventory_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY i.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

if (empty($items)): ?>
    <p class="empty-text">Ничего не найдено.</p>
<?php else: ?>
    <p class="inventory-section-title">Оборудование (<?= count($items) ?>)</p>
    <div class="inventory-grid">
        <?php foreach ($items as $item): 
            $statusClass = '';
            if ($item['status'] === 'Рабочий') $statusClass = 'status-working';
            elseif ($item['status'] === 'Сломан') $statusClass = 'status-broken';
            elseif ($item['status'] === 'В ремонте') $statusClass = 'status-repair';
        ?>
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
                    <span class="inventory-card-status <?= $statusClass ?>"><?= $item['status'] ?></span>
                </div>
                <?php if ($item['last_date_check']): ?>
                <p class="inventory-card-date">Проверен: <?= date('d.m.Y', strtotime($item['last_date_check'])) ?></p>
                <?php endif; ?>
                <div class="inventory-card-actions">
                    <a href="/?page=admin-inventory&working=<?= $item['id'] ?>" class="btn btn-outline btn-sm">Проверен</a>
                    <a href="/?page=admin-inventory&repair=<?= $item['id'] ?>" class="btn btn-outline btn-sm">В ремонт</a>
                    <a href="/?page=admin-inventory&broken=<?= $item['id'] ?>" class="btn btn-outline btn-sm">Сломан</a>
                    <a href="/?page=admin-inventory&decommission=<?= $item['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('Списать?')">Списать</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>