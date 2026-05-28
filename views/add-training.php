<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /?page=login');
    exit;
}

$pdo = getPDO();

$stmt = $pdo->prepare("SELECT r.name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$role = $stmt->fetchColumn();

if (!in_array($role, ['Тренер', 'Менеджер', 'Администратор'])) {
    echo "<div class='container'><h1>Доступ запрещён</h1></div>";
    return;
}

$success = '';
$error = '';
$warning = '';

$types = $pdo->query("SELECT * FROM training_types ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $training_type_id = $_POST['training_type_id'] ?? 0;
    $place = trim($_POST['place'] ?? '');
    $start_time = $_POST['start_time'] ?? '';
    $duration = $_POST['duration'] ?? 60;
    $max_participants = $_POST['max_participants'] ?? 20;
    $price = $_POST['price'] ?? 0;
    $is_personal = $_POST['is_personal'] ?? 'Нет';
    $description = trim($_POST['description'] ?? '');
    $client_id = $_POST['client_id'] ?? 0;
    
    if (empty($title) || empty($place) || empty($start_time) || !$training_type_id) {
        $error = 'Заполните все обязательные поля';
    } elseif (strtotime($start_time) < time()) {
        $error = 'Нельзя указать прошедшую дату';
    } elseif ($is_personal === 'Да' && !$client_id) {
        $error = 'Выберите клиента для персональной тренировки';
    } else {
        // Проверка абонемента клиента для персональной тренировки
        if ($is_personal === 'Да' && $client_id) {
            $stmt = $pdo->prepare("
                SELECT ca.remaining_classes_coach, ca.end_date, u.first_name, u.last_name
                FROM client_abonements ca
                JOIN users u ON ca.client_id = u.id
                WHERE ca.client_id = ? AND ca.end_date >= CURDATE()
                AND ca.remaining_classes_coach > 0
                ORDER BY ca.end_date ASC LIMIT 1
            ");
            $stmt->execute([$client_id]);
            $abonement = $stmt->fetch();
            
            if (!$abonement) {
                $stmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
                $stmt->execute([$client_id]);
                $client = $stmt->fetch();
                $warning = 'У клиента ' . $client['first_name'] . ' ' . $client['last_name'] . ' нет активного абонемента с занятиями с тренером. Напомните о необходимости приобрести абонемент.';
            }
        }
        
        if (!$error) {
            $stmt = $pdo->prepare("
                INSERT INTO schedule (trainer_id, training_type_id, title, place, start_time, duration, max_participants, price, is_personal, description, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Запланирована')
            ");
            $stmt->execute([$_SESSION['user_id'], $training_type_id, $title, $place, $start_time, $duration, $max_participants, $price, $is_personal, $description]);
            
            // Если персональная — сразу записываем клиента
            if ($is_personal === 'Да' && $client_id) {
                $training_id = $pdo->lastInsertId();
                $stmt = $pdo->prepare("INSERT INTO training_bookings (client_id, schedule_id, booking_date, status) VALUES (?, ?, NOW(), 'Записан')");
                $stmt->execute([$client_id, $training_id]);
                
                // Списываем занятие
                $stmt = $pdo->prepare("UPDATE client_abonements SET remaining_classes_coach = remaining_classes_coach - 1 WHERE client_id = ? AND remaining_classes_coach > 0 AND end_date >= CURDATE() ORDER BY end_date ASC LIMIT 1");
                $stmt->execute([$client_id]);
            }
            
            header('Location: /?page=my-trainings');
            exit;
        }
    }
}
?>

<div class="container">
    <a href="/?page=my-trainings" class="back-link">← Назад</a>
    <h1>Добавить тренировку</h1>
    
    <?php if ($warning): ?>
        <div class="alert" style="background: rgba(255,152,0,0.2); border: 1px solid #FF9800; color: #FF9800;"><?= $warning ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="edit-training-grid">
        <div class="edit-form-block">
            <h2>Новая тренировка</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Название тренировки *</label>
                    <input type="text" name="title" required placeholder="Например: Кроссфит для начинающих">
                </div>
                
                <div class="form-group">
                    <label>Тип тренировки *</label>
                    <select name="training_type_id" required>
                        <option value="">Выберите тип...</option>
                        <?php foreach ($types as $type): ?>
                        <option value="<?= $type['id'] ?>"><?= htmlspecialchars($type['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group form-group-half">
                        <label>Место проведения *</label>
                        <input type="text" name="place" required placeholder="Зал №1">
                    </div>
                    <div class="form-group form-group-half">
                        <label>Дата и время начала *</label>
                        <input type="datetime-local" name="start_time" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group form-group-half">
                        <label>Длительность (минут)</label>
                        <input type="number" name="duration" min="30" max="180" value="60">
                    </div>
                    <div class="form-group form-group-half">
                        <label>Максимум участников</label>
                        <input type="number" name="max_participants" id="maxParticipants" min="1" max="50" value="20">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group form-group-half">
                        <label>Цена (0 = бесплатно)</label>
                        <input type="number" name="price" min="0" step="100" value="0">
                    </div>
                    <div class="form-group form-group-half">
                        <label>Тип занятия</label>
                        <select name="is_personal" id="isPersonal">
                            <option value="Нет">Групповое</option>
                            <option value="Да">Персональное</option>
                        </select>
                    </div>
                </div>
                
                <!-- Выбор клиента для персональной -->
                <div class="form-group" id="clientSelectGroup" style="display: none;">
                    <label>Клиент *</label>
                    <input type="text" id="clientSearch" placeholder="Поиск по имени, фамилии или телефону..." autocomplete="off">
                    <input type="hidden" name="client_id" id="clientId">
                    <div class="search-results" id="searchResults"></div>
                </div>
                
                <div class="form-group" id="descGroup">
                    <label>Описание</label>
                    <textarea name="description" rows="4" placeholder="Опишите тренировку..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Добавить тренировку</button>
            </form>
        </div>
        
        <div class="edit-users-block">
            <h2>Подсказки</h2>
            <div class="hint-card"><p><strong>Дата</strong> — укажите будущую дату и время.</p></div>
            <div class="hint-card"><p><strong>Персональная</strong> — выберите клиента из списка.</p></div>
            <div class="hint-card"><p><strong>Абонемент</strong> — проверяется автоматически.</p></div>
        </div>
    </div>
</div>

<script>
// Выбор персональной — показываем поле клиента
document.getElementById('isPersonal').addEventListener('change', function() {
    var clientGroup = document.getElementById('clientSelectGroup');
    var maxInput = document.getElementById('maxParticipants');
    var titleInput = document.querySelector('input[name="title"]');
    var descGroup = document.getElementById('descGroup');
    
    if (this.value === 'Да') {
        clientGroup.style.display = 'block';
        maxInput.value = 1;
        maxInput.disabled = true;
        titleInput.value = 'Персональная тренировка';
        descGroup.style.display = 'none';
    } else {
        clientGroup.style.display = 'none';
        maxInput.disabled = false;
        maxInput.value = 20;
        if (titleInput.value === 'Персональная тренировка') titleInput.value = '';
        descGroup.style.display = 'block';
    }
});

// Поиск клиентов
document.getElementById('clientSearch').addEventListener('input', function() {
    var query = this.value.trim();
    var container = document.getElementById('searchResults');
    if (query.length < 2) { container.innerHTML = ''; return; }
    
    fetch('/?page=search-clients&q=' + encodeURIComponent(query))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            container.innerHTML = '';
            if (data.length === 0) {
                container.innerHTML = '<div class="search-item-empty">Ничего не найдено</div>';
                return;
            }
            data.forEach(function(client) {
                var div = document.createElement('div');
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