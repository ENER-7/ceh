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

// Удаление
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM extra_services WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $success = 'Услуга удалена!';
}

// Типы услуг
$types = $pdo->query("SELECT * FROM extra_service_types ORDER BY name")->fetchAll();

// Добавление / редактирование
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $name = trim($_POST['name'] ?? '');
    $short_desc = trim($_POST['short_desc'] ?? '');
    $full_desc = trim($_POST['full_desc'] ?? '');
    $price = $_POST['price'] ?? null;
    $type_id = $_POST['type_id'] ?? null;
    $photo_name = $_POST['old_photo'] ?? null;
    
    if (empty($name)) {
        $error = 'Введите название услуги';
    } else {
        // Загрузка фото
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array(strtolower($ext), $allowed)) {
                $photo_name = 'service_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../public/img/' . $photo_name);
            }
        }
        
        if ($id) {
            $stmt = $pdo->prepare("UPDATE extra_services SET name=?, short_desc=?, full_desc=?, price=?, type_id=?, photo=? WHERE id=?");
            $stmt->execute([$name, $short_desc, $full_desc, $price, $type_id, $photo_name, $id]);
            $success = 'Услуга обновлена!';
        } else {
            $stmt = $pdo->prepare("INSERT INTO extra_services (name, short_desc, full_desc, price, type_id, photo) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $short_desc, $full_desc, $price, $type_id, $photo_name]);
            $_POST = [];
        }
    }
}

// Все услуги
$services = $pdo->query("SELECT es.*, est.name AS type_name FROM extra_services es LEFT JOIN extra_service_types est ON es.type_id = est.id ORDER BY es.name")->fetchAll();

// Редактирование
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM extra_services WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
}
?>

<div class="container">
    <h1>Управление услугами</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <!-- Форма -->
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto 30px;">
        <h2><?= $edit ? 'Редактировать' : 'Новая услуга' ?></h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
            <input type="hidden" name="old_photo" value="<?= $edit['photo'] ?? '' ?>">
            
            <div class="form-group">
                <label>Название *</label>
                <input type="text" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? $edit['name'] ?? '') ?>" placeholder="Например: Массаж">
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Тип услуги</label>
                    <select name="type_id">
                        <option value="">Без типа</option>
                        <?php foreach ($types as $type): ?>
                        <option value="<?= $type['id'] ?>" <?= ($_POST['type_id'] ?? $edit['type_id'] ?? '') == $type['id'] ? 'selected' : '' ?>><?= htmlspecialchars($type['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group form-group-half">
                    <label>Цена (пусто = бесплатно)</label>
                    <input type="number" name="price" min="0" step="100" value="<?= htmlspecialchars($_POST['price'] ?? $edit['price'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Краткое описание</label>
                <textarea name="short_desc" rows="2"><?= htmlspecialchars($_POST['short_desc'] ?? $edit['short_desc'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Полное описание</label>
                <textarea name="full_desc" rows="3"><?= htmlspecialchars($_POST['full_desc'] ?? $edit['full_desc'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Фото</label>
                <?php if ($edit && $edit['photo']): ?>
                    <img src="/img/<?= $edit['photo'] ?>" style="width: 100px; border-radius: 10px; margin-bottom: 10px; display: block;">
                <?php endif; ?>
                <label class="custom-file-upload">
                    Загрузить фото
                    <input type="file" name="photo" accept=".jpg,.jpeg,.png,.gif">
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <?= $edit ? 'Сохранить изменения' : 'Добавить услугу' ?>
            </button>
            
            <?php if ($edit): ?>
                <a href="/?page=admin-services" class="btn btn-outline" style="width: 100%; margin-top: 10px;">Отмена</a>
            <?php endif; ?>
        </form>
    </div>
    
    <!-- Список услуг -->
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto;">
        <h2>Все услуги (<?= count($services) ?>)</h2>
        <?php if (empty($services)): ?>
            <p class="empty-text">Услуг нет.</p>
        <?php else: ?>
            <?php foreach ($services as $service): ?>
            <div class="passport-row">
                <div>
                    <p style="color: #EBEBEB; font-weight: 600;"><?= htmlspecialchars($service['name']) ?></p>
                    <p style="color: #838383; font-size: 13px;">
                        <?= $service['type_name'] ?: 'Без типа' ?> • 
                        <?= $service['price'] ? number_format($service['price'], 0, ',', ' ') . ' ₽' : 'Бесплатно' ?>
                    </p>
                </div>
                <div style="display: flex; gap: 8px;">
                    <a href="/?page=admin-service-edit&id=<?= $service['id'] ?>" class="btn btn-outline btn-sm">Изменить</a>
                    <a href="?delete=<?= $service['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('Удалить?')">Удалить</a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>