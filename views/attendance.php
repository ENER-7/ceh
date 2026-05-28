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

// Отметка прихода
if (isset($_POST['check_in'])) {
    $user_id = $_POST['user_id'] ?? 0;
    if ($user_id) {
        $stmt = $pdo->prepare("INSERT INTO visit_history (visitor_id, start_time) VALUES (?, NOW())");
        $stmt->execute([$user_id]);
        $success = 'Приход отмечен!';
    }
}

// Отметка ухода
if (isset($_POST['check_out'])) {
    $user_id = $_POST['user_id'] ?? 0;
    if ($user_id) {
        $stmt = $pdo->prepare("UPDATE visit_history SET end_time = NOW() WHERE visitor_id = ? AND end_time IS NULL ORDER BY start_time DESC LIMIT 1");
        $stmt->execute([$user_id]);
    }
}
?>

<div class="container">
    <h1>Посещаемость</h1>
    <p class="section-subtitle">Отметьте приход или уход клиента</p>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="issue-grid">
        <div class="edit-form-block">
            <h2>Отметить посещение</h2>
            
            <div class="form-group">
                <label>Поиск клиента</label>
                <input type="text" id="attendanceSearch" placeholder="Введите телефон, имя или фамилию..." autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" class="service-search" style="width: 100%;">
                <div class="search-results" id="attendanceResults"></div>
            </div>
        </div>
        
        <div class="edit-users-block">
            <h2>Сегодня в зале</h2>
            <?php
            $stmt = $pdo->query("SELECT u.id AS user_id, u.first_name, u.last_name, vh.id AS visit_id, vh.start_time FROM visit_history vh JOIN users u ON vh.visitor_id = u.id WHERE DATE(vh.start_time) = CURDATE() AND vh.end_time IS NULL ORDER BY vh.start_time DESC");
            $inside = $stmt->fetchAll();
            ?>
            <?php if (empty($inside)): ?>
                <p class="empty-text">Пока никого нет.</p>
            <?php else: ?>
                <?php foreach ($inside as $person): ?>
                <div class="booking-user-card" style="padding: 15px; margin-bottom: 10px;">
                    <div>
                        <p class="booking-user-name"><?= htmlspecialchars($person['last_name'] . ' ' . $person['first_name']) ?></p>
                        <p class="booking-user-phone">В зале с <?= date('H:i', strtotime($person['start_time'])) ?></p>
                    </div>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="user_id" value="<?= $person['user_id'] ?>">
                        <button type="submit" name="check_out" class="btn btn-outline btn-sm">Выбыл</button>
                    </form>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.getElementById('attendanceSearch').addEventListener('input', function() {
    const query = this.value.trim();
    const container = document.getElementById('attendanceResults');
    
    if (query.length < 2) {
        container.innerHTML = '';
        return;
    }
    
    fetch('/?page=search-clients&q=' + encodeURIComponent(query))
        .then(function(response) { return response.json(); })
        .then(function(data) {
            container.innerHTML = '';
            
            if (data.length === 0) {
                container.innerHTML = '<div class="search-item-empty">Ничего не найдено</div>';
                return;
            }
            
            data.forEach(function(client) {
                const div = document.createElement('div');
                div.className = 'search-item';
                div.innerHTML = '<strong>' + client.last_name + ' ' + client.first_name + '</strong> — ' + client.phone +
                    '<div style="margin-top: 5px;">' +
                    '<form method="POST" style="display: inline;"><input type="hidden" name="user_id" value="' + client.id + '"><button type="submit" name="check_in" class="btn btn-primary btn-sm">Пришёл</button></form> ' +
                    '<form method="POST" style="display: inline;"><input type="hidden" name="user_id" value="' + client.id + '"><button type="submit" name="check_out" class="btn btn-outline btn-sm">Ушёл</button></form>' +
                    '</div>';
                container.appendChild(div);
            });
        });
});
</script>