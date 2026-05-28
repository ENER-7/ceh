<?php
$pdo = getPDO();

$months_ru = ['', 'Января', 'Февраля', 'Марта', 'Апреля', 'Мая', 'Июня', 'Июля', 'Августа', 'Сентября', 'Октября', 'Ноября', 'Декабря'];

// Получаем типы тренировок для фильтра
$stmt = $pdo->query("SELECT * FROM training_types ORDER BY name");
$types = $stmt->fetchAll();

// Начальные значения фильтров
$filter_date = isset($_GET['filter_date']) && $_GET['filter_date'] === '1';
$date_filter = $_GET['date'] ?? date('Y-m-d');
$type_filter = $_GET['type'] ?? '';
$sort = $_GET['sort'] ?? 'date_asc';
?>

<div class="container">
    <h1>Тренировки</h1>
    <p class="section-subtitle">Выберите удобное время и запишитесь на занятие</p>
    
    <!-- Фильтры -->
    <div class="filters-block">
        <div class="filter-row">
            <!-- По дате -->
            <label class="filter-checkbox">
                <span>По дате</span>
                <input type="checkbox" id="filterDate" <?= $filter_date ? 'checked' : '' ?>>
            </label>
            
            <!-- Тип тренировки -->
            <div class="filter-select-inline">
                <label>Тип тренировки</label>
                <select id="filterType">
                    <option value="">Все типы</option>
                    <?php foreach ($types as $type): ?>
                    <option value="<?= htmlspecialchars($type['name']) ?>" <?= $type_filter === $type['name'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($type['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-select-inline" id="filterSortGroup">
                <label>Порядок</label>
                <select id="filterSort">
                    <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Сначала новые</option>
                    <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : '' ?>>Сначала старые</option>
                    <option value="type_asc" <?= $sort === 'type_asc' ? 'selected' : '' ?>>По типу</option>
                </select>
            </div>
        </div>
        
        <!-- Ряд дат -->
        <div class="date-scroll" id="dateScroll" style="display: <?= $filter_date ? 'flex' : 'none' ?>; margin-top: 15px;">
            <?php
            $start = new DateTime();
            $day_ru = ['Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'];

            for ($i = 0; $i < 13; $i++) {
                $d = $start->format('Y-m-d');
                $day_name = $day_ru[$start->format('w')];
                $active = ($d === $date_filter) ? 'active' : '';
                if ($i === 0 && !isset($_GET['date'])) $active = 'active';
            ?>
            <label class="date-item <?= $active ?>" data-date="<?= $d ?>">
                <span class="date-day"><?= $day_name ?></span>
                <span class="date-num"><?= $start->format('d.m') ?></span>
            </label>
            <?php
                $start->modify('+1 day');
            }
            ?>
        </div>
    </div>
    
    <!-- Список тренировок -->
    <div class="schedule-list" id="scheduleList">
        <p class="empty-text">Загрузка...</p>
    </div>
</div>

<script>
function loadTrainings() {
    const filterDate = document.getElementById('filterDate');
    const filterType = document.getElementById('filterType');
    const filterSort = document.getElementById('filterSort');
    
    const useDate = filterDate.checked ? '1' : '0';
    const selectedDate = document.querySelector('.date-item.active') ? document.querySelector('.date-item.active').dataset.date : '';
    const type = filterType.value;
    const sort = useDate === '1' ? 'date_asc' : filterSort.value;
    
    let url = '/?page=schedule-data&filter_date=' + useDate + '&type=' + encodeURIComponent(type) + '&sort=' + sort;
    if (useDate === '1' && selectedDate) {
        url += '&date=' + selectedDate;
    }
    
    fetch(url)
        .then(function(response) { return response.text(); })
        .then(function(html) {
            document.getElementById('scheduleList').innerHTML = html;
        });
}

// Галочка «По дате»
document.getElementById('filterDate').addEventListener('change', function() {
    var sortGroup = document.getElementById('filterSortGroup');
    var dateScroll = document.getElementById('dateScroll');
    
    if (this.checked) {
        dateScroll.style.display = 'flex';
        sortGroup.style.display = 'none';
        if (!document.querySelector('.date-item.active')) {
            var firstDate = document.querySelector('.date-item');
            if (firstDate) firstDate.classList.add('active');
        }
    } else {
        dateScroll.style.display = 'none';
        sortGroup.style.display = 'flex';
        document.querySelectorAll('.date-item').forEach(function(el) { el.classList.remove('active'); });
    }
    loadTrainings();
});

// Выбор даты
document.getElementById('dateScroll').addEventListener('click', function(e) {
    var item = e.target.closest('.date-item');
    if (!item) return;
    document.querySelectorAll('.date-item').forEach(function(el) { el.classList.remove('active'); });
    item.classList.add('active');
    loadTrainings();
});

document.getElementById('filterType').addEventListener('change', loadTrainings);
document.getElementById('filterSort').addEventListener('change', loadTrainings);

loadTrainings();
</script>