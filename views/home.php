<div class="hero">
    <div class="container">
        <h1>Преобразите свое тело <br> вместе с нами</h1>
        <p>Современный фитнес-клуб с профессиональным оборудованием <br> и опытными тренерами. Достигайте своих целей в комфортной <br> атмосфере и с поддержкой экспертов.</p>
        <div class="buttons">
            <a href="/?page=register" class="btn btn-primary">Начать тренировки</a>
            <a href="/?page=about" class="btn btn-outline">Есть вопрос?</a>
        </div>
    </div>
</div>

<section class="section section-gray">
    <div class="container">
        <h2>Почему именно мы</h2>
        <p class="section-subtitle">Мы предлагаем все необходимое для достижения ваших спортивных амбиций</p>
        <div class="features">
            <div class="feature">
                <div class="feature-img">
                    <img src="/img/Gantel.png" alt="Оборудование">
                </div>
                <h3>Первоклассное оборудование</h3>
                <p>Тренажеры от ведущих мировых производителей для эффективных и безопасных тренировок</p>
            </div>
            <div class="feature">
                <div class="feature-img">
                    <img src="/img/Chel.png" alt="Тренеры">
                </div>
                <h3>Лучшие тренера</h3>
                <p>Наши тренеры - сертифицированные специалисты CrossFit Level 1, обладают огромным опытом и личными спортивными достижениями</p>
            </div>
            <div class="feature">
                <div class="feature-img">
                    <img src="/img/Chas.png" alt="График">
                </div>
                <h3>Удобный график</h3>
                <p>Работаем с 8:00 до 22:00 в будни, с 10:00 до 18:00 в выходные, чтобы вы могли тренироваться в удобное время.</p>
            </div>
        </div>
    </div>
</section>
<section class="section">
    <div class="container">
        <h2>Абонементы</h2>
        <p class="section-subtitle">Каждый найдет подходящий вариант для себя.</p>
        
        <div class="carousel-container carousel">
            <button class="carousel-btn prev" id="abonementPrev">❮</button>
            <div class="carousel-track-container">
                <div class="carousel-track" id="abonementTrack">
                    <?php
                    $pdo = getPDO();
                    $stmt = $pdo->query("SELECT * FROM abonements WHERE status = 'Доступен'");
                    $abonements = $stmt->fetchAll();
                    foreach ($abonements as $abonement):
                    ?>
                    <div class="carousel-card">
                        <div class="abonement-card">
                            <h3><?= htmlspecialchars($abonement['name']) ?></h3>
                            <div class="price"><?= number_format($abonement['price'], 0, ',', ' ') ?> ₽</div>
                            <p><?= htmlspecialchars($abonement['description']) ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <button class="carousel-btn next" id="abonementNext">❯</button>
        </div>
        
        <div class="all-link">
            <a href="/?page=abonements" class="btn btn-primary">Все абонименты</a>
        </div>
    </div>
</section>

<section class="section section-gray">
    <div class="container">
        <h2>Отзывы клиентов</h2>
        <p class="section-subtitle">Наши клиенты очень высоко оценивают наши услуги.</p>
        
        <div class="carousel-container">
            <button class="carousel-btn prev" id="reviewPrev">❮</button>
            <div class="carousel-track-container">
                <div class="carousel-track" id="reviewTrack">
                    <?php
                    $stmt = $pdo->query("
                        SELECT r.*, u.first_name, u.last_name, u.photo, u.date_registration 
                        FROM reviews r 
                        JOIN users u ON r.client_id = u.id 
                        WHERE r.status = 'Опубликован' 
                        AND CHAR_LENGTH(r.text) >= 90 
                        AND CHAR_LENGTH(r.text) <= 300 
                        ORDER BY r.created_at DESC 
                        LIMIT 13
                    ");
                    $reviews = $stmt->fetchAll();
                    foreach ($reviews as $review):
                        $months = (new DateTime($review['date_registration']))->diff(new DateTime());
                        $years = $months->y;
                        $monthsText = $months->m;
                    ?>
                    <div class="carousel-card carousel-card-wide">
                        <div class="review-card-wide">
                            <p class="review-text">«<?= htmlspecialchars($review['text']) ?>»</p>
                            <div class="review-bottom">
                                <div class="review-user">
                                    <div class="review-avatar">
                                        <img src="/img/<?= $review['photo'] ?: 'avatar-default.png' ?>" alt="<?= htmlspecialchars($review['first_name']) ?>">
                                    </div>
                                    <div class="review-user-info">
                                        <p class="review-name"><?= htmlspecialchars($review['first_name'] . ' ' . $review['last_name']) ?></p>
                                        <p class="review-months">С нами <?= $years > 0 ? $years . ' год' : $monthsText . ' мес.' ?></p>
                                    </div>
                                </div>
                                <div class="review-rating-block">
                                    <span class="review-rating-value"><?= $review['rating'] ?></span>
                                    <span class="review-star">★</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <button class="carousel-btn next" id="reviewNext">❯</button>
        </div>
    </div>
</section>
<section class="section section-quote">
    <div class="container">
        <blockquote class="quote">
            <p>«Ты не найдешь время — ты должен его создать. Никто не сделает тебя сильным, кроме тебя самого.»</p>
            <cite>— ЦЕХ</cite>
        </blockquote>
    </div>
</section>