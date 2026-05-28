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

$stmt = $pdo->prepare("SELECT * FROM extra_services WHERE id = ?");
$stmt->execute([$id]);
$service = $stmt->fetch();

if (!$service) {
    echo "<div class='container'><h1>Услуга не найдена</h1></div>";
    return;
}

$types = $pdo->query("SELECT * FROM extra_service_types ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $short_desc = trim($_POST['short_desc'] ?? '');
    $full_desc = trim($_POST['full_desc'] ?? '');
    $price = $_POST['price'] ?? null;
    $type_id = $_POST['type_id'] ?? null;
    $photo_name = $service['photo'];
    
    if (empty($name)) {
        $error = 'Введите название услуги';
    } else {
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array(strtolower($ext), $allowed)) {
                $photo_name = 'service_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../public/img/' . $photo_name);
            }
        }
        
        $stmt = $pdo->prepare("UPDATE extra_services SET name=?, short_desc=?, full_desc=?, price=?, type_id=?, photo=? WHERE id=?");
        $stmt->execute([$name, $short_desc, $full_desc, $price, $type_id, $photo_name, $id]);
        
        $stmt = $pdo->prepare("SELECT * FROM extra_services WHERE id = ?");
        $stmt->execute([$id]);
        $service = $stmt->fetch();
    }
}
?>

<div class="container">
    <h1>Редактирование услуги</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto;">
        <h2><?= htmlspecialchars($service['name']) ?></h2>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Название *</label>
                <input type="text" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? $service['name']) ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Тип услуги</label>
                    <select name="type_id">
                        <option value="">Без типа</option>
                        <?php foreach ($types as $type): ?>
                        <option value="<?= $type['id'] ?>" <?= ($_POST['type_id'] ?? $service['type_id']) == $type['id'] ? 'selected' : '' ?>><?= htmlspecialchars($type['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group form-group-half">
                    <label>Цена (пусто = бесплатно)</label>
                    <input type="number" name="price" min="0" step="100" value="<?= htmlspecialchars($_POST['price'] ?? $service['price'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Краткое описание</label>
                <textarea name="short_desc" rows="2"><?= htmlspecialchars($_POST['short_desc'] ?? $service['short_desc'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Полное описание</label>
                <textarea name="full_desc" rows="3"><?= htmlspecialchars($_POST['full_desc'] ?? $service['full_desc'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Фото</label>
                <?php if ($service['photo']): ?>
                    <img src="/img/<?= $service['photo'] ?>" style="width: 100px; border-radius: 10px; margin-bottom: 10px; display: block;">
                <?php endif; ?>
                <label class="custom-file-upload">
                    Загрузить новое фото
                    <input type="file" name="photo" accept=".jpg,.jpeg,.png,.gif">
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Сохранить изменения</button>
        </form>
    </div>
</div>