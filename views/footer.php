    </main>
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h3>ЦЕХ</h3>
                    <?php if (isset($user_role)): ?>
                        <?php if ($user_role === 'Администратор'): ?>
                            <p>Панель администратора. Вы имеете полный доступ к управлению системой. Обеспечьте безопасность учётных данных.</p>
                        <?php elseif ($user_role === 'Менеджер'): ?>
                            <p>Панель менеджера. Работайте с клиентами, выдавайте абонементы, следите за расписанием и посещаемостью.</p>
                        <?php elseif ($user_role === 'Тренер'): ?>
                            <p>Панель тренера. Управляйте тренировками, отмечайте посещаемость, следите за расписанием занятий.</p>
                        <?php else: ?>
                            <p>Современный фитнес-клуб с полным спектром услуг для достижения ваших спортивных целей. Профессиональное оборудование, опытные тренеры и комфортная атмосфера.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p>Современный фитнес-клуб с полным спектром услуг для достижения ваших спортивных целей. Профессиональное оборудование, опытные тренеры и комфортная атмосфера.</p>
                    <?php endif; ?>
                    <div class="social-links">
                        <a href="http://vk.com/crossfit_vologda_tsekh" target="_blank">
                            <img src="/img/vk.png" alt="ВКонтакте" style="width: 24px; height: 24px;">
                        </a>
                    </div>
                </div>
                <div class="footer-col">
                    <h3>Контакты</h3>
                    <ul>
                        <li>г. Вологда, ул. Конева, 15</li>
                        <li>+7 (921) 123-45-67</li>
                        <li>info@cekh35.ru</li>
                        <li>Пн-Пт: 8:00 – 22:00 | Сб-Вс: 10:00 – 18:00</li>
                    </ul>
                </div>
                <?php if (!isset($_SESSION['user_id']) || (isset($user_role) && $user_role === 'Пользователь')): ?>
                <div class="footer-col">
                    <h3>Быстрые ссылки</h3>
                    <ul>
                        <li><a href="/">Главная</a></li>
                        <li><a href="/?page=abonements">Абонементы</a></li>
                        <li><a href="/?page=trainers">Тренеры</a></li>
                        <li><a href="/?page=reviews">Отзывы</a></li>
                        <li><a href="/?page=contacts">Контакты</a></li>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 Фитнес-клуб «ЦЕХ». Все права защищены.</p>
            </div>
        </div>
    </footer>
    <script src="/js/script.js"></script>
</body>
</html>