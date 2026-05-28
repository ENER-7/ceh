<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /?page=login');
    exit;
}

$pdo = getPDO();

$stmt = $pdo->prepare("SELECT r.name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$role = $stmt->fetchColumn();

if (!in_array($role, ['Менеджер', 'Администратор'])) {
    echo "<div class='container'><h1>Доступ запрещён</h1></div>";
    return;
}

$success = '';
$error = '';

// Абонементы
$abonements = $pdo->query("SELECT * FROM abonements WHERE status = 'Доступен' ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = $_POST['client_id'] ?? 0;
    $abonement_id = $_POST['abonement_id'] ?? 0;
    
    if (!$client_id || !$abonement_id) {
        $error = 'Выберите клиента и абонемент';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM abonements WHERE id = ?");
        $stmt->execute([$abonement_id]);
        $abonement = $stmt->fetch();
        
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime("+{$abonement['validity_period']} days"));
        
        $stmt = $pdo->prepare("
            INSERT INTO client_abonements (client_id, abonement_id, start_date, end_date, remaining_classes, remaining_classes_coach, issued, purchase_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $client_id,
            $abonement_id,
            $start_date,
            $end_date,
            $abonement['count_sessions'],
            $abonement['count_sessions_coach'],
            $_SESSION['user_id']
        ]);
        $success = 'Абонемент успешно выдан!';
    }
}
?>

<div class="container">
    <h1>Выдача абонементов</h1>
    <p class="section-subtitle">Выберите клиента и абонемент для оформления</p>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="issue-grid">
        <div class="edit-form-block">
            <h2>Новый договор</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Поиск клиента</label>
                    <input type="text" id="clientSearch" placeholder="Введите телефон, имя или фамилию..." autocomplete="off" value="<?= htmlspecialchars($_POST['client_name'] ?? '') ?>">
                    <input type="hidden" name="client_id" id="clientId" value="<?= htmlspecialchars($_POST['client_id'] ?? '') ?>">
                    <div class="search-results" id="searchResults"></div>
                </div>
                
                <div class="form-group">
                    <label>Абонемент</label>
                    <select name="abonement_id" required>
                        <option value="">Выберите абонемент...</option>
                        <?php foreach ($abonements as $abonement): ?>
                        <option value="<?= $abonement['id'] ?>" <?= ($_POST['abonement_id'] ?? '') == $abonement['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($abonement['name']) ?> — <?= number_format($abonement['price'], 0, ',', ' ') ?> ₽
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">Выдать абонемент</button>
            </form>
        </div>
        
        <div class="edit-users-block">
            <h2>Информация</h2>
            <div class="hint-card">
                <p><strong>Срок действия</strong> начнётся с сегодняшнего дня.</p>
            </div>
            <div class="hint-card">
                <p><strong>Поиск клиента</strong> — введите 2+ символа для поиска по телефону, имени или фамилии.</p>
            </div>
            <div class="hint-card">
                <p><strong>Оплата</strong> производится на ресепшене.</p>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('clientSearch').addEventListener('input', function() {
    const query = this.value.trim();
    if (query.length < 2) {
        document.getElementById('searchResults').innerHTML = '';
        return;
    }
    
    fetch('/?page=search-clients&q=' + encodeURIComponent(query))
        .then(function(response) { return response.json(); })
        .then(function(data) {
            const container = document.getElementById('searchResults');
            container.innerHTML = '';
            
            if (data.length === 0) {
                container.innerHTML = '<div class="search-item-empty">Ничего не найдено</div>';
                return;
            }
            
            data.forEach(function(client) {
                const div = document.createElement('div');
                div.className = 'search-item';
                div.textContent = client.last_name + ' ' + client.first_name + ' — ' + client.phone;
                div.onclick = function() {
                    document.getElementById('clientSearch').value = client.last_name + ' ' + client.first_name + ' (' + client.phone + ')';
                    document.getElementById('clientId').value = client.id;
                    container.innerHTML = '';
                };
                container.appendChild(div);
            });
        });
});
</script>