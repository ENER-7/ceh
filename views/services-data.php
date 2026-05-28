<?php
$pdo = getPDO();

$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';

$sql = "SELECT es.*, est.name AS type_name FROM extra_services es LEFT JOIN extra_service_types est ON es.type_id = est.id WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND es.name LIKE ?";
    $params[] = "%$search%";
}
if ($type_filter) {
    $sql .= " AND es.type_id = ?";
    $params[] = $type_filter;
}
$sql .= " ORDER BY es.name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

if (empty($services)): ?>
    <p class="empty-text">Услуг не найдено.</p>
<?php else: ?>
    <?php foreach ($services as $service): ?>
    <div class="service-card">
        <?php if ($service['photo']): ?>
        <div class="service-photo">
            <img src="/img/services/<?= htmlspecialchars($service['photo']) ?>" alt="<?= htmlspecialchars($service['name']) ?>">
        </div>
        <?php else: ?>
        <div class="service-photo service-photo-empty">
            <img src="/img/services/def.png" alt="Нет фото">
        </div>
        <?php endif; ?>
        <div class="service-info">
            <h3><?= htmlspecialchars($service['name']) ?></h3>
            <?php if ($service['type_name']): ?>
            <span class="service-type-badge"><?= htmlspecialchars($service['type_name']) ?></span>
            <?php endif; ?>
            <p class="service-short"><?= htmlspecialchars($service['short_desc']) ?></p>
            <?php if ($service['price']): ?>
            <div class="service-price"><?= number_format($service['price'], 0, ',', ' ') ?> ₽</div>
            <?php else: ?>
            <div class="service-price service-free">Бесплатно</div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>