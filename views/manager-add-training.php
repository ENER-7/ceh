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

$types = $pdo->query("SELECT * FROM training_types ORDER BY name")->fetchAll();
$trainers = $pdo->query("SELECT u.id, u.first_name, u.last_name FROM users u JOIN roles r ON u.role_id = r.id WHERE r.name = 'Тренер' AND u.status = 'Активен' ORDER BY u.last_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $training_type_id = $_POST['training_type_id'] ?? 0;
    $trainer_id = $_POST['trainer_id'] ?? 0;
    $place = trim($_POST['place'] ?? '');
    $start_time = $_POST['start_time'] ?? '';
    $duration = $_POST['duration'] ?? 60;
    $max_participants = $_POST['max_participants'] ?? 20;
    $price = $_POST['price'] ?? 0;
    $is_personal = $_POST['is_personal'] ?? 'Нет';
    $description = trim($_POST['description'] ?? '');
    
    if (empty($title) || empty($place) || empty($start_time) || !$training_type_id || !$trainer_id) {
        $error = 'Заполните все обязательные поля';
    } elseif (strtotime($start_time) < time()) {
        $error = 'Нельзя указать прошедшую дату';
    } else {
        $stmt = $pdo->prepare("INSERT INTO schedule (trainer_id, training_type_id, title, place, start_time, duration, max_participants, price, is_personal, description, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Запланирована')");
        $stmt->execute([$trainer_id, $training_type_id, $title, $place, $start_time, $duration, $max_participants, $price, $is_personal, $description]);
        $success = 'Тренировка добавлена!';
    }
}
?>

<div class="container">
    <h1>Добавить тренировку</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="edit-form-block" style="max-width: 700px; margin: 0 auto;">
        <h2>Новая тренировка</h2>
        <form method="POST">
            <div class="form-group">
                <label>Название *</label>
                <input type="text" name="title" required placeholder="Например: Кроссфит для начинающих">
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Тип тренировки *</label>
                    <select name="training_type_id" required>
                        <option value="">Выберите тип...</option>
                        <?php foreach ($types as $type): ?>
                        <option value="<?= $type['id'] ?>"><?= htmlspecialchars($type['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group form-group-half">
                    <label>Тренер *</label>
                    <select name="trainer_id" required>
                        <option value="">Выберите тренера...</option>
                        <?php foreach ($trainers as $trainer): ?>
                        <option value="<?= $trainer['id'] ?>"><?= htmlspecialchars($trainer['last_name'] . ' ' . $trainer['first_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Место *</label>
                    <input type="text" name="place" required placeholder="Зал №1">
                </div>
                <div class="form-group form-group-half">
                    <label>Дата и время *</label>
                    <input type="datetime-local" name="start_time" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Длительность (мин)</label>
                    <input type="number" name="duration" min="30" max="180" value="60">
                </div>
                <div class="form-group form-group-half">
                    <label>Макс. участников</label>
                    <input type="number" name="max_participants" min="1" max="50" value="20">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group form-group-half">
                    <label>Цена (0 = бесплатно)</label>
                    <input type="number" name="price" min="0" step="100" value="0">
                </div>
                <div class="form-group form-group-half">
                    <label>Тип занятия</label>
                    <select name="is_personal">
                        <option value="Нет">Групповое</option>
                        <option value="Да">Персональное</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group" id="descGroup">
                <label>Описание</label>
                <textarea name="description" rows="3" placeholder="Опишите тренировку..."></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Добавить тренировку</button>
        </form>
    </div>
</div>

<script>
document.querySelector('select[name="is_personal"]').addEventListener('change', function() {
    const maxInput = document.querySelector('input[name="max_participants"]');
    const titleInput = document.querySelector('input[name="title"]');
    const descGroup = document.querySelector('#descGroup');
    const descInput = document.querySelector('textarea[name="description"]');
    
    if (this.value === 'Да') {
        maxInput.value = 1;
        maxInput.disabled = true;
        titleInput.value = 'Персональная тренировка';
        descGroup.style.display = 'none';
        descInput.value = '';
    } else {
        maxInput.disabled = false;
        maxInput.value = 20;
        if (titleInput.value === 'Персональная тренировка') {
            titleInput.value = '';
        }
        descGroup.style.display = 'block';
    }
});
</script>