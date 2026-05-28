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

$success = '';
$error = '';

$categories = $pdo->query("SELECT * FROM inventory_categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $inventory_number = trim($_POST['inventory_number'] ?? '');
    $category_id = $_POST['category_id'] ?? 0;
    $check_interval_days = $_POST['check_interval_days'] ?? null;
    $notes = trim($_POST['notes'] ?? '');
    $photo_name = null;
    
    if (empty($name) || !$category_id) {
        $error = 'Заполните обязательные поля';
    } else {
        // Загрузка фото
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array(strtolower($ext), $allowed)) {
                $photo_name = 'inv_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../public/img/inventory/' . $photo_name);
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO inventory (name, inventory_number, category_id, check_interval_days, last_date_check, status, photo, notes) VALUES (?, ?, ?, ?, CURDATE(), 'Рабочий', ?, ?)");
        $stmt->execute([$name, $inventory_number ?: null, $category_id, $check_interval_days ?: null, $photo_name, $notes ?: null]);
        $success = 'Инвентарь добавлен!';
    }
}
?>

<div class="container">
    <h1>Добавить инвентарь</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="edit-form-block" style="max-width: 600px; margin: 0 auto;">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Название *</label>
                    <input type="text" name="name" required placeholder="Например: Гантели 10 кг">
                </div>
                <div class="form-group form-group-half">
                    <label>Инвентарный номер *</label>
                    <input type="text" name="inventory_number" required placeholder="Например: INV-004">
                </div>
            </div>
            
            <div class="form-group">
                <label>Категория *</label>
                <select name="category_id" required>
                    <option value="">Выберите категорию...</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Фото</label>
                <label class="custom-file-upload">
                    Загрузить фото
                    <input type="file" name="photo" accept=".jpg,.jpeg,.png,.gif">
                </label>
            </div>
            
            <div class="form-group">
                <label>Интервал проверки (дней, необязательно)</label>
                <input type="number" name="check_interval_days" min="1" placeholder="Например: 30">
            </div>
            
            <div class="form-group">
                <label>Примечание</label>
                <textarea name="notes" rows="3"></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Добавить</button>
        </form>
    </div>
</div>