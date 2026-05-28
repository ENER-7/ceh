<?php
$pdo = getPDO();

$in_repair = $pdo->query("SELECT i.*, ic.name AS category_name FROM inventory i JOIN inventory_categories ic ON i.category_id = ic.id WHERE i.status = 'В ремонте' AND i.is_decommissioned = FALSE ORDER BY i.name")->fetchAll();

if (empty($in_repair)): ?>
    <p class="empty-text">Нет оборудования в ремонте.</p>
<?php else: ?>
    <p class="inventory-section-title">В ремонте (<?= count($in_repair) ?>)</p>
    <div class="inventory-grid">
        <?php foreach ($in_repair as $item): ?>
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
                    <span class="inventory-card-status status-repair">В ремонте</span>
                </div>
                <div class="inventory-card-actions">
                    <a href="/?page=admin-inventory&working=<?= $item['id'] ?>" class="btn btn-outline btn-sm">В строй</a>
                    <a href="/?page=admin-inventory&decommission=<?= $item['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('Списать?')">Списать</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>