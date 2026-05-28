<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /?page=login');
    exit;
}

$pdo = getPDO();
$success = '';
$error = '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password_new = $_POST['password_new'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    if (empty($phone) || empty($email)) {
        $error = 'Заполните телефон и почту';
    } elseif (!preg_match('/^(\+7|8)\d{10}$/', preg_replace('/[^0-9+]/', '', $phone))) {
        $error = 'Телефон должен начинаться с +7 или 8 и содержать 11 цифр';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email';
    } elseif (!empty($password_new)) {
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*()_+\-=\[\]{};\'":\\|,.<>\/?`~]).{6,}$/', $password_new)) {
            $error = 'Пароль: латиница, от 6 символов, минимум 1 заглавная, 1 строчная, 1 цифра, 1 спецсимвол';
        } elseif ($password_new !== $password_confirm) {
            $error = 'Пароли не совпадают';
        }
    }
    
    // Проверка уникальности телефона и email
    if (!$error) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE (phone = ? OR email = ?) AND id != ?");
        $stmt->execute([$phone, $email, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            $error = 'Телефон или почта уже заняты другим пользователем';
        }
    }
    
    // Загрузка аватарки
    $photo_name = $user['photo'];
    if (!$error && isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array(strtolower($ext), $allowed)) {
            $photo_name = 'user_' . $_SESSION['user_id'] . '_' . date('Y-m-d_H-i-s') . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../public/img/' . $photo_name);
        }
    }
    
    if (!$error) {
        if (!empty($password_new)) {
            $stmt = $pdo->prepare("UPDATE users SET phone=?, email=?, password=?, photo=? WHERE id=?");
            $stmt->execute([$phone, $email, password_hash($password_new, PASSWORD_DEFAULT), $photo_name, $_SESSION['user_id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET phone=?, email=?, photo=? WHERE id=?");
            $stmt->execute([$phone, $email, $photo_name, $_SESSION['user_id']]);
        }
        $_SESSION['user_name'] = $user['first_name'];
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
}
?>

<div class="container">
    <div class="auth-page auth-page-register">
        <h1>Редактирование профиля</h1>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST" class="form auth-form" enctype="multipart/form-data">

             <div class="form-group">
                <label>Аватарка</label>
                <div class="avatar-upload">
                    <img src="/img/<?= $user['photo'] ?: 'avatar-default.png' ?>" alt="Аватарка" class="avatar-preview" id="avatarPreview">
                    <label class="custom-file-upload"> Загрузить фото
                        <input type="file" name="photo" accept=".jpg,.jpeg,.png,.gif" onchange="previewAvatar(this)">
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label>Телефон</label>
                <input type="tel" name="phone" required placeholder="+7 (___) ___-__-__" required value="<?= htmlspecialchars($_POST['phone'] ?? $user['phone']) ?>">
            </div>
            
            <div class="form-group">
                <label>Почта</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? $user['email']) ?>">
            </div>
            
            <div class="form-group">
                <label>Новый пароль (оставьте пустым, если не меняете)</label>
                <div class="password-field">
                    <input type="password" name="password_new" id="password_new" placeholder="********">
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <img src="/img/eye.png" alt="Показать пароль" class="eye-icon" id="eyeIcon">
                    </button>
                </div>
                <p class="password-hint">Пароль: латиница, от 6 символов, минимум 1 заглавная, 1 строчная, 1 цифра, 1 спецсимвол</p>
            </div>
            
            <div class="form-group">
                <label>Подтверждение нового пароля</label>
                <input type="password" name="password_confirm" id="password_confirm" placeholder="********">
            </div>
            
            <div class="form-actions">
                <a href="/?page=profile" class="btn btn-outline">Назад</a>
                <button type="submit" class="btn btn-primary">Сохранить</button>
            </div>
        </form>
    </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('password_new');
    const icon = document.getElementById('eyeIcon');
    if (!input || !icon) return;
    if (input.type === 'password') {
        input.type = 'text';
        icon.src = '/img/eye-off.png';
    } else {
        input.type = 'password';
        icon.src = '/img/eye.png';
    }
}

function previewAvatar(input) {
    const preview = document.getElementById('avatarPreview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>