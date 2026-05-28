<?php
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    if (empty($phone) || empty($last_name) || empty($first_name) || empty($email) || empty($password) || empty($password_confirm)) {
        $error = 'Заполните все обязательные поля';
    } elseif (!preg_match('/^\+7 \(\d{3}\) \d{3}-\d{2}-\d{2}$/', $phone)) {
        $error = 'Введите телефон в формате +7 (XXX) XXX-XX-XX';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*]).{6,}$/', $password)) {
        $error = 'Пароль: латиница, от 6 символов, минимум 1 заглавная, 1 строчная, 1 цифра, 1 спецсимвол (!@#$%^&*)';
    } elseif ($password !== $password_confirm) {
        $error = 'Пароли не совпадают';
    } else {
        $phone_clean = '+7' . preg_replace('/\D/', '', substr($phone, 2));
        $pdo = getPDO();
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ? OR email = ?");
        $stmt->execute([$phone_clean, $email]);
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким телефоном или почтой уже существует';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO users (last_name, first_name, middle_name, phone, email, password, date_registration) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $last_name,
                $first_name,
                $middle_name ?: null,
                $phone_clean,
                $email,
                password_hash($password, PASSWORD_DEFAULT)
            ]);
            $success = 'Регистрация успешна! Теперь вы можете <a href="/?page=login">войти</a>.';
        }
    }
}
?>

<div class="container">
    <div class="auth-page auth-page-register">
        <h1>Регистрация</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php else: ?>
        
        <form method="POST" class="form auth-form">
            <div class="form-group">
                <label>Телефон</label>
                <input type="tel" name="phone" required placeholder="+7 (___) ___-__-__" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label>Фамилия</label>
                <input type="text" name="last_name" required placeholder="Иванов" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Имя</label>
                    <input type="text" name="first_name" required placeholder="Иван" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>">
                </div>
                <div class="form-group form-group-half">
                    <label>Отчество</label>
                    <input type="text" name="middle_name" placeholder="Иванович" value="<?= htmlspecialchars($_POST['middle_name'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Почта</label>
                <input type="email" name="email" required placeholder="example@mail.ru" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label>Пароль</label>
                <div class="password-field">
                    <input type="password" name="password" id="password" required placeholder="********">
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <img src="/img/eye.png" alt="Показать пароль" class="eye-icon" id="eyeIcon">
                    </button>
                </div>
                <p class="password-hint">Пароль: латиница, от 6 символов, минимум 1 заглавная, 1 строчная, 1 цифра, 1 спецсимвол (!@#$%^&*)</p>
            </div>

            <div class="form-group">
                <label>Повторение пароля</label>
                <input type="password" name="password_confirm" id="password_confirm" required placeholder="********">
            </div>
            
            <div class="form-actions">
                <a href="/?page=login" class="btn btn-outline">Вход</a>
                <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
            </div>
        </form>
        
        <?php endif; ?>
    </div>
</div>