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

// Подарочные абонементы
$gifts = $pdo->query("SELECT * FROM abonements WHERE name LIKE 'Подарок%' AND status = 'Архивный' ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'] ?? 0;
    $passport = trim($_POST['passport'] ?? '');
    $passport = preg_replace('/\D/', '', $passport); // Убираем всё кроме цифр
    $gift_id = $_POST['gift_id'] ?? 0;
    
    if (!$user_id || empty($passport)) {
        $error = 'Выберите пользователя и заполните паспорт';
    } else {
        $stmt = $pdo->prepare("UPDATE users SET passport = ? WHERE id = ?");
        $stmt->execute([$passport, $user_id]);
        
        if ($gift_id) {
            $stmt = $pdo->prepare("SELECT * FROM abonements WHERE id = ?");
            $stmt->execute([$gift_id]);
            $gift = $stmt->fetch();
            
            $start_date = date('Y-m-d');
            $end_date = date('Y-m-d', strtotime("+{$gift['validity_period']} days"));
            
            $stmt = $pdo->prepare("
                INSERT INTO client_abonements (client_id, abonement_id, start_date, end_date, remaining_classes, remaining_classes_coach, issued, purchase_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$user_id, $gift_id, $start_date, $end_date, $gift['count_sessions'], $gift['count_sessions_coach'], $_SESSION['user_id']]);
        }
        
        $success = 'Паспорт сохранён' . ($gift_id ? ' и подарок выдан!' : '!');
    }
}
?>

<div class="container">
    <h1>Заполнение паспортных данных</h1>
    <p class="section-subtitle">Пользователи без паспорта могут получить подарок</p>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <!-- Поиск -->
    <div class="service-filters">
        <input type="text" id="passportSearch" placeholder="Поиск по имени, фамилии или телефону..." class="service-search">
    </div>
    
    <!-- Результаты -->
    <div class="edit-form-block" style="max-width: 100%;">
        <div id="passportResults">
            <?php
            $allUsers = $pdo->query("SELECT id, last_name, first_name, phone FROM users WHERE role_id = 1 AND (passport IS NULL OR passport = '') AND status = 'Активен' ORDER BY last_name")->fetchAll();
            ?>
            <?php if (empty($allUsers)): ?>
                <p style="text-align: center; color: #4CAF50; font-size: 18px; padding: 40px;">✅ У всех пользователей заполнены паспортные данные!</p>
            <?php else: ?>
                <?php foreach ($allUsers as $user): ?>
                <form method="POST" class="passport-row">
                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                    
                    <div class="passport-user-info">
                        <span class="passport-user-name"><?= htmlspecialchars($user['last_name'] . ' ' . $user['first_name']) ?></span>
                        <span class="passport-user-phone"><?= htmlspecialchars($user['phone']) ?></span>
                    </div>
                    
                    <div class="passport-inputs">
                        <input type="text" name="passport" placeholder="0000 000000" maxlength="11" required class="passport-field">
                        
                        <select name="gift_id" class="gift-select">
                            <option value="">Без подарка</option>
                            <?php foreach ($gifts as $gift): ?>
                            <option value="<?= $gift['id'] ?>"><?= htmlspecialchars($gift['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        
                        <button type="submit" class="btn btn-primary btn-sm">Отправить</button>
                    </div>
                </form>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Маска паспорта
document.querySelectorAll('input[name="passport"]').forEach(function(input) {
    input.addEventListener('input', function() {
        let value = this.value.replace(/\D/g, '');
        value = value.substring(0, 10);
        
        let formatted = '';
        if (value.length > 0) formatted += value.substring(0, 4);
        if (value.length > 4) formatted += ' ' + value.substring(4, 10);
        
        this.value = formatted;
    });
});

// Поиск
document.getElementById('passportSearch').addEventListener('input', function() {
    const query = this.value.trim();
    const container = document.getElementById('passportResults');
    
    if (query.length < 2) {
        location.reload();
        return;
    }
    
    fetch('/?page=search-passport&q=' + encodeURIComponent(query))
        .then(function(response) { return response.text(); })
        .then(function(html) {
            container.innerHTML = html;
        });
});
</script>