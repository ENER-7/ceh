<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /?page=login');
    exit;
}

$pdo = getPDO();

$stmt = $pdo->prepare("SELECT r.name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$role = $stmt->fetchColumn();

if ($role !== 'Администратор') {
    echo "<div class='container'><h1>Доступ запрещён</h1></div>";
    return;
}

$id = $_GET['id'] ?? 0;
$success = '';
$error = '';

$stmt = $pdo->prepare("SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    echo "<div class='container'><h1>Пользователь не найден</h1></div>";
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $last_name = trim($_POST['last_name'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $passport = trim($_POST['passport'] ?? '');
    $date_birth = $_POST['date_birth'] ?? '';
    $role_id = $_POST['role_id'] ?? $user['role_id'];
    $status = $_POST['status'] ?? $user['status'];
    $password_new = $_POST['password_new'] ?? '';
    
    if (empty($last_name) || empty($first_name) || empty($phone)) {
        $error = 'Заполните обязательные поля';
    } else {
        if ($password_new) {
            $stmt = $pdo->prepare("UPDATE users SET role_id=?, last_name=?, first_name=?, middle_name=?, phone=?, email=?, passport=?, date_birth=?, status=?, password=? WHERE id=?");
            $stmt->execute([$role_id, $last_name, $first_name, $middle_name ?: null, $phone, $email ?: null, $passport ?: null, $date_birth ?: null, $status, password_hash($password_new, PASSWORD_DEFAULT), $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET role_id=?, last_name=?, first_name=?, middle_name=?, phone=?, email=?, passport=?, date_birth=?, status=? WHERE id=?");
            $stmt->execute([$role_id, $last_name, $first_name, $middle_name ?: null, $phone, $email ?: null, $passport ?: null, $date_birth ?: null, $status, $id]);
        }
        $success = 'Данные обновлены!';
        
        $stmt = $pdo->prepare("SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
    }
}

$roles = $pdo->query("SELECT * FROM roles ORDER BY name")->fetchAll();
?>

<div class="container">
    <h1>Редактирование: <?= htmlspecialchars($user['last_name'] . ' ' . $user['first_name']) ?></h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto;">
        <form method="POST">
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Фамилия *</label>
                    <input type="text" name="last_name" required value="<?= htmlspecialchars($_POST['last_name'] ?? $user['last_name']) ?>">
                </div>
                <div class="form-group form-group-half">
                    <label>Имя *</label>
                    <input type="text" name="first_name" required value="<?= htmlspecialchars($_POST['first_name'] ?? $user['first_name']) ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Отчество</label>
                <input type="text" name="middle_name" value="<?= htmlspecialchars($_POST['middle_name'] ?? $user['middle_name'] ?? '') ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Телефон *</label>
                    <input type="tel" name="phone" required value="<?= htmlspecialchars($_POST['phone'] ?? $user['phone']) ?>">
                </div>
                <div class="form-group form-group-half">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? $user['email'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Паспорт</label>
                    <<input type="text" name="passport" placeholder="0000 000000" maxlength="11"  value="<?= htmlspecialchars($_POST['passport'] ?? $user['passport'] ?? '') ?>">
                </div>
                <div class="form-group form-group-half">
                    <label>Дата рождения</label>
                    <input type="date" name="date_birth" value="<?= htmlspecialchars($_POST['date_birth'] ?? $user['date_birth'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Роль</label>
                    <select name="role_id">
                        <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= ($_POST['role_id'] ?? $user['role_id']) == $r['id'] ? 'selected' : '' ?>><?= $r['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group form-group-half">
                    <label>Статус</label>
                    <select name="status">
                        <option value="Активен" <?= ($_POST['status'] ?? $user['status']) === 'Активен' ? 'selected' : '' ?>>Активен</option>
                        <option value="Заблокирован" <?= ($_POST['status'] ?? $user['status']) === 'Заблокирован' ? 'selected' : '' ?>>Заблокирован</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Новый пароль (оставьте пустым, если не меняете)</label>
                <input type="password" name="password_new" placeholder="********">
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Сохранить изменения</button>
        </form>
    </div>
</div>