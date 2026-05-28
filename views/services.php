<?php
$pdo = getPDO();

// Типы для фильтра
$types = $pdo->query("SELECT * FROM extra_service_types ORDER BY name")->fetchAll();
?>

<div class="page-hero page-hero-services">
    <div class="container">
        <h1>Дополнительные услуги</h1>
        <p>Сделайте ваши тренировки ещё комфортнее</p>
    </div>
</div>

<div class="container">
    <!-- Поиск и фильтр -->
    <div class="service-filters">
        <input type="text" id="serviceSearch" placeholder="Поиск по названию..." class="service-search">
        <select id="serviceType" class="service-select">
            <option value="">Все типы</option>
            <?php foreach ($types as $type): ?>
            <option value="<?= $type['id'] ?>"><?= htmlspecialchars($type['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Список услуг -->
    <div class="services-grid" id="servicesGrid">
        <p class="empty-text">Загрузка...</p>
    </div>
</div>

<script>
function loadServices() {
    const search = document.getElementById('serviceSearch').value;
    const type = document.getElementById('serviceType').value;
    
    fetch('/?page=services-data&search=' + encodeURIComponent(search) + '&type=' + type)
        .then(function(response) { return response.text(); })
        .then(function(html) {
            document.getElementById('servicesGrid').innerHTML = html;
        });
}

document.getElementById('serviceSearch').addEventListener('input', loadServices);
document.getElementById('serviceType').addEventListener('change', loadServices);

loadServices();
</script>