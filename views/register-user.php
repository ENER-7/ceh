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

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $passport = trim($_POST['passport'] ?? '');
    $passport = preg_replace('/\D/', '', $passport); // Убираем всё кроме цифр
    $password = $_POST['password'] ?? '';
    
    if (empty($phone) || empty($last_name) || empty($first_name)) {
        $error = 'Заполните обязательные поля';
    } elseif (!preg_match('/^\+7 \(\d{3}\) \d{3}-\d{2}-\d{2}$/', $phone)) {
        $error = 'Введите телефон в формате +7 (XXX) XXX-XX-XX';
    } else {
        $phone_clean = '+7' . preg_replace('/\D/', '', substr($phone, 2));
        
        // Проверка уникальности
        if ($email) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ? OR email = ?");
            $stmt->execute([$phone_clean, $email]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
            $stmt->execute([$phone_clean]);
        }
        
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким телефоном или почтой уже существует';
        } else {
            if (empty($password)) {
                $password = 'User123!';
            }
            $stmt = $pdo->prepare("INSERT INTO users (role_id, last_name, first_name, middle_name, phone, email, passport, password, photo, date_registration) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'avatar-default.png', NOW())");
            $stmt->execute([1, $last_name, $first_name, $middle_name ?: null, $phone_clean, $email ?: null, $passport ?: null, $password]);
            
            $_POST = [];
        }
    }
}
?>

<div class="container">
    <h1>Регистрация пользователя</h1>
    <p class="section-subtitle">Зарегистрируйте нового клиента</p>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="issue-grid">
        <div class="edit-form-block">
            <h2>Данные пользователя</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group form-group-half">
                        <label>Фамилия *</label>
                        <input type="text" name="last_name" required value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>">
                    </div>
                    <div class="form-group form-group-half">
                        <label>Имя *</label>
                        <input type="text" name="first_name" required value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Отчество</label>
                    <input type="text" name="middle_name" value="<?= htmlspecialchars($_POST['middle_name'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label>Телефон *</label>
                    <input type="tel" name="phone" required placeholder="+7 (___) ___-__-__" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label>Паспорт (серия и номер)</label>
                    <input type="text" name="passport" placeholder="0000 000000" maxlength="11" value="<?= htmlspecialchars($_POST['passport'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label>Пароль (оставьте пустым — будет User123!)</label>
                    <input type="password" name="password" placeholder="Не менее 6 символов">
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Зарегистрировать</button>
            </form>
        </div>
        
        <div class="edit-users-block">
            <h2>Информация</h2>
            <div class="hint-card">
                <p><strong>Телефон</strong> — будет использоваться для входа.</p>
            </div>
            <div class="hint-card">
                <p><strong>Пароль</strong> — если не указать, будет User123!</p>
            </div>
            <div class="hint-card">
                <p><strong>Роль</strong> — создаётся обычный пользователь.</p>
            </div>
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
</script>