document.addEventListener('DOMContentLoaded', function() {
    
    // Карусель
    function createCarousel(trackId, prevBtnId, nextBtnId) {
        const track = document.getElementById(trackId);
        const prevBtn = document.getElementById(prevBtnId);
        const nextBtn = document.getElementById(nextBtnId);
        
        if (!track || !prevBtn || !nextBtn) return;
        
        const cards = track.children;
        let currentIndex = 0;
        let cardsPerView = 3;
        
        function updateCardsPerView() {
            if (trackId === 'reviewTrack') {
                cardsPerView = 1;
            } else {
                if (window.innerWidth <= 768) {
                    cardsPerView = 1;
                } else if (window.innerWidth <= 992) {
                    cardsPerView = 2;
                } else {
                    cardsPerView = 3;
                }
            }
        }
        
        function updateButtons() {
            prevBtn.disabled = currentIndex === 0;
            nextBtn.disabled = currentIndex >= cards.length - cardsPerView;
        }
        
        function slide(direction) {
            updateCardsPerView();
            const cardWidth = cards[0].offsetWidth + 30;
            
            if (direction === 'next' && currentIndex < cards.length - cardsPerView) {
                currentIndex++;
            } else if (direction === 'prev' && currentIndex > 0) {
                currentIndex--;
            }
            
            track.style.transform = 'translateX(-' + (currentIndex * cardWidth) + 'px)';
            updateButtons();
        }
        
        updateCardsPerView();
        updateButtons();
        
        prevBtn.addEventListener('click', function() { slide('prev'); });
        nextBtn.addEventListener('click', function() { slide('next'); });
        
        window.addEventListener('resize', function() {
            updateCardsPerView();
            const cardWidth = cards[0].offsetWidth + 30;
            track.style.transform = 'translateX(-' + (currentIndex * cardWidth) + 'px)';
            updateButtons();
        });
    }
    
    createCarousel('abonementTrack', 'abonementPrev', 'abonementNext');
    createCarousel('reviewTrack', 'reviewPrev', 'reviewNext');
    
});

// Защита картинок от скачивания
document.addEventListener('DOMContentLoaded', function() {
    // Запрет правого клика на картинках
    document.addEventListener('contextmenu', function(e) {
        if (e.target.tagName === 'IMG') {
            e.preventDefault();
        }
    });
    
    // Запрет перетаскивания картинок
    document.querySelectorAll('img').forEach(function(img) {
        img.addEventListener('dragstart', function(e) {
            e.preventDefault();
        });
    });
});

// Переключение видимости пароля
function togglePassword() {
    const input = document.getElementById('password');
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

// Обновление капчи
function refreshCaptcha() {
    fetch('/?page=refresh-captcha')
        .then(function(response) { return response.json(); })
        .then(function(data) {
            const captchaNumber = document.querySelector('.captcha-number');
            if (captchaNumber) {
                captchaNumber.textContent = data.code;
            }
        });
}

// Календарь
let currentMonth = new Date().getMonth() + 1;
let currentYear = new Date().getFullYear();

const monthsRu = ['', 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];

// Берём начальный месяц/год из заголовка календаря на странице
const calendarTitle = document.getElementById('calendarTitle');
if (calendarTitle) {
    const parts = calendarTitle.textContent.split(' ');
    if (parts.length === 2) {
        const monthIndex = monthsRu.indexOf(parts[0]);
        if (monthIndex !== -1) {
            currentMonth = monthIndex;
            currentYear = parseInt(parts[1]);
        }
    }
}

function bookTraining(id) {
    fetch('/?page=quick-book&id=' + id)
        .then(function() {
            loadTrainings();
        });
}

// Бургер-меню
function toggleMenu() {
    const nav = document.getElementById('mainNav');
    const auth = document.getElementById('mobileAuth');
    const btn = document.querySelector('.burger-btn');
    
    nav.classList.toggle('active');
    if (auth) auth.classList.toggle('active');
    btn.classList.toggle('active');
}

// Маска телефона
function applyPhoneMask(input) {
    input.addEventListener('input', function(e) {
        // Убираем всё кроме цифр
        let value = this.value.replace(/\D/g, '');
        
        // Если первая цифра 8 — меняем на 7
        if (value.length > 0 && value[0] === '8') {
            value = '7' + value.substring(1);
        }
        
        // Если первая цифра не 7 — добавляем 7
        if (value.length > 0 && value[0] !== '7') {
            value = '7' + value;
        }
        
        // Ограничиваем 11 цифрами
        value = value.substring(0, 11);
        
        // Форматируем
        let formatted = '+7';
        if (value.length > 1) formatted += ' (' + value.substring(1, 4);
        if (value.length >= 4) formatted += ') ' + value.substring(4, 7);
        if (value.length >= 7) formatted += '-' + value.substring(7, 9);
        if (value.length >= 9) formatted += '-' + value.substring(9, 11);
        
        this.value = formatted;
    });
    
    // Backspace перепрыгивает через скобки, тире и пробелы
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace') {
            let cursorPos = this.selectionStart;
            
            while (cursorPos > 0) {
                let charBefore = this.value.charAt(cursorPos - 1);
                if (/\d/.test(charBefore)) {
                    break; 
                }
                cursorPos--;
            }

            if (cursorPos !== this.selectionStart) {
                e.preventDefault();
                this.setSelectionRange(cursorPos, cursorPos);
                
                this.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    });
    
    // При потере фокуса — если только +7, очищаем
    input.addEventListener('blur', function() {
        if (this.value.replace(/\D/g, '').length <= 1) {
            this.value = '';
        }
    });
    
    // При фокусе — если пусто, ставим +7
    input.addEventListener('focus', function() {
        if (this.value === '') {
            this.value = '+7 (';
        }
    });
}

// Применяем маски ко всем полям
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('input[type="tel"]').forEach(function(input) {
        applyPhoneMask(input);
    });
});

function changeMonth(direction) {
    currentMonth += direction;
    if (currentMonth < 1) {
        currentMonth = 12;
        currentYear--;
    }
    if (currentMonth > 12) {
        currentMonth = 1;
        currentYear++;
    }
    
    const title = document.getElementById('calendarTitle');
    if (title) {
        title.textContent = monthsRu[currentMonth] + ' ' + currentYear;
    }
    
    fetch('/?page=calendar-data&month=' + currentMonth + '&year=' + currentYear)
        .then(function(response) { return response.json(); })
        .then(function(data) {
            const grid = document.getElementById('calendarGrid');
            if (!grid) return;
            
            grid.innerHTML = '';
            
            const dayNames = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
            dayNames.forEach(function(name) {
                const div = document.createElement('div');
                div.className = 'calendar-day-name';
                div.textContent = name;
                grid.appendChild(div);
            });
            
            for (let i = 1; i < data.startDay; i++) {
                const div = document.createElement('div');
                div.className = 'calendar-day calendar-day-empty';
                grid.appendChild(div);
            }
            
            for (let day = 1; day <= data.daysInMonth; day++) {
                const div = document.createElement('div');
                div.className = 'calendar-day';
                div.textContent = day;
                
                const dateStr = data.year + '-' + String(data.month).padStart(2, '0') + '-' + String(day).padStart(2, '0');
                if (data.visitDates && data.visitDates.indexOf(dateStr) !== -1) {
                    div.classList.add('calendar-day-visited');
                }
                
                grid.appendChild(div);
            }
        });
}