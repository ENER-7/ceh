<?php
$error = '';

// Генерируем случайный код из 3 цифр
if (!isset($_SESSION['captcha_code'])) {
    $_SESSION['captcha_code'] = rand(100, 999);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone_raw = trim($_POST['phone'] ?? '');
    $phone = '+7' . preg_replace('/\D/', '', substr($phone_raw, 2));
    $password = $_POST['password'] ?? '';
    $captcha_input = $_POST['captcha'] ?? '';
    
    if (empty($phone) || empty($password) || empty($captcha_input)) {
        $error = 'Заполните все поля';
    } elseif ($captcha_input != $_SESSION['captcha_code']) {
        $error = 'Неверный код';
        $_SESSION['captcha_code'] = rand(100, 999);
    } else {
        $pdo = getPDO();
        $stmt = $pdo->prepare("SELECT id, password, first_name, status FROM users WHERE phone = ?");
        $stmt->execute([$phone]);
        $user = $stmt->fetch();
        
        if ($user && $password === $user['password']) {
            if ($user['status'] === 'Заблокирован') {
                $error = 'Ваш аккаунт заблокирован';
                $_SESSION['captcha_code'] = rand(100, 999);
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['first_name'];
                $_SESSION['show_announcement'] = true;
                unset($_SESSION['captcha_code']);
                
                // Редирект в зависимости от роли
                $stmt = $pdo->prepare("SELECT r.name FROM roles r JOIN users u ON u.role_id = r.id WHERE u.id = ?");
                $stmt->execute([$user['id']]);
                $role = $stmt->fetchColumn();
                
                if ($role === 'Тренер') {
                    header('Location: /?page=my-trainings');
                } elseif ($role === 'Менеджер') {
                    header('Location: /?page=manager-schedule');
                } elseif ($role === 'Администратор') {
                    header('Location: /?page=admin');
                } else {
                    header('Location: /?page=profile');
                }
                exit;
            }
        } else {
            $error = 'Неверный логин или пароль';
            $_SESSION['captcha_code'] = rand(100, 999);
        }
    }
}
?>

<div class="container">
    <div class="auth-page">
        <h1>Вход</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST" class="form auth-form">
            <div class="form-group">
                <label>Логин</label>
                <input type="tel" name="phone" required placeholder="+7 (___) ___-__-__" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label>Пароль</label>
                <div class="password-field">
                    <input type="password" name="password" id="password" required placeholder="********">
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <img src="/img/eye.png" alt="Показать пароль" class="eye-icon" id="eyeIcon">
                    </button>
                </div>
            </div>
            
            <div class="form-group">
                <label>Код</label>
                <div class="captcha-row">
                    <div class="captcha-code">
                        <span class="captcha-number"><?= $_SESSION['captcha_code'] ?></span>
                    </div>
                    <div class="captcha-right">
                        <input type="text" name="captcha" required placeholder="Введите код" maxlength="3" class="captcha-input">
                        <button type="button" class="captcha-refresh" onclick="refreshCaptcha()" title="Обновить код">↻</button>
                    </div>
                </div>
            </div>
                        
            <div class="form-actions">
                <a href="/?page=register" class="btn btn-outline">Зарегистрироваться</a>
                <button type="submit" class="btn btn-primary">Войти</button>
            </div>
        </form>
    </div>
</div>