<?php
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (empty($name) || empty($phone) || empty($message)) {
        $error = 'Пожалуйста, заполните все поля';
    } else {
        // Сохраняем в БД
        $pdo = getPDO();
        $stmt = $pdo->prepare("INSERT INTO contact_messages (name, phone, message, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$name, $phone, $message]);
        $_POST = [];
    }
}
?>

<div class="page-hero page-hero-contacts">
    <div class="container">
        <h1>Контакты</h1>
        <p>Мы всегда рады видеть вас в нашем клубе. Свяжитесь с нами любым удобным способом или приходите в гости!</p>
    </div>
</div>

<div class="container">
    <div class="contacts-grid">
        <div class="contacts-info">
            <h2>Наши контакты</h2>
            
            <div class="contact-item">
                <div class="contact-text">
                    <h3>Адрес</h3>
                    <p>г. Вологда, ул. Конева, 15</p>
                </div>
            </div>
            
            <div class="contact-item">
                <div class="contact-text">
                    <h3>Телефон</h3>
                    <p>+7 (921) 123-45-67</p>
                </div>
            </div>
            
            <div class="contact-item">
                <div class="contact-text">
                    <h3>Почта</h3>
                    <p>info@cekh35.ru</p>
                </div>
            </div>
            
            <div class="contact-item">
                <div class="contact-text">
                    <h3>Режим работы</h3>
                    <p>Пн-Пт: 8:00 – 22:00</p>
                    <p>Сб-Вс: 10:00 – 18:00</p>
                </div>
            </div>
            
            <div class="contact-social">
                <h3>Мы в соцсетях</h3>
                <div class="social-links">
                    <a href="http://vk.com/crossfit_vologda_tsekh" target="_blank">
                        <img src="/img/vk.png" alt="ВКонтакте" style="width: 32px; height: 32px;">
                    </a>
                </div>
            </div>
        </div>
        
        <div class="contacts-form-block">
            <h2>Напишите нам</h2>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?= $error ?></div>
            <?php endif; ?>
            
            <?php if (!$success): ?>
            <form method="POST" class="contact-form">
                <div class="form-group">
                    <label>Ваше имя</label>
                    <input type="text" name="name" required maxlength="50" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Телефон</label>
                    <input type="tel" name="phone" required maxlength="18" placeholder="+7 (___) ___-__-__" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Сообщение</label>
                    <textarea name="message" rows="5" required maxlength="700"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Отправить</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="contacts-map">
        <script type="text/javascript" charset="utf-8" async src="https://api-maps.yandex.ru/services/constructor/1.0/js/?um=constructor%3A35576f8fd04fe470f6b8f3897906d47edd0411acf381fa933ca54f9cf72c0dd0&amp;width=100%25&amp;height=400&amp;lang=ru_RU&amp;scroll=true"></script>
    </div>
</div>