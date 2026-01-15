// Основной JavaScript файл

document.addEventListener('DOMContentLoaded', function() {
    // 1. Инициализация времени
    updateTime();
    setInterval(updateTime, 1000);
    
    // 2. Инициализация пинг
    simulatePing();
    
    // 3. Эффект частиц
    initParticles();
    
    // 4. Обработка формы
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }
    
    // 5. Обработка регистрации
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', handleRegistration);
    }
});

// Обновление времени
function updateTime() {
    const now = new Date();
    const timeStr = now.toLocaleTimeString('ru-RU', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
    
    const timeElement = document.getElementById('currentTime');
    if (timeElement) {
        timeElement.textContent = timeStr;
    }
}

// Симуляция пинга
function simulatePing() {
    const pingElement = document.getElementById('ping');
    if (pingElement) {
        setInterval(() => {
            const ping = Math.floor(Math.random() * 20) + 10;
            pingElement.textContent = `${ping}ms`;
            
            // Анимация
            pingElement.style.color = ping < 20 ? '#00ff88' : '#ffcc00';
            pingElement.style.transform = 'scale(1.2)';
            setTimeout(() => {
                pingElement.style.transform = 'scale(1)';
            }, 200);
        }, 3000);
    }
}

// Переключение видимости пароля
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const toggleBtn = event.currentTarget;
    const icon = toggleBtn.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Показать модальное окно регистрации
function showRegistration() {
    const modal = document.getElementById('registrationModal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Анимация появления
        setTimeout(() => {
            modal.style.opacity = '1';
        }, 10);
    }
}

// Скрыть модальное окно
function hideRegistration() {
    const modal = document.getElementById('registrationModal');
    if (modal) {
        modal.style.opacity = '0';
        setTimeout(() => {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }, 300);
    }
}

// Показать восстановление
function showRecovery() {
    const email = prompt('Введите ваш email для восстановления доступа:');
    if (email && email.includes('@')) {
        // Показать индикатор отправки
        const alert = document.createElement('div');
        alert.className = 'cyber-alert';
        alert.innerHTML = `
            <i class="fas fa-paper-plane"></i>
            <span>Инструкция отправлена на ${email}</span>
            <button class="alert-close" onclick="this.parentElement.remove()">×</button>
        `;
        document.querySelector('.cyber-form').prepend(alert);
        
        // Автоматическое скрытие через 5 секунд
        setTimeout(() => {
            if (alert.parentElement) {
                alert.remove();
            }
        }, 5000);
    }
}

// Обработка входа
function handleLogin(e) {
    e.preventDefault();
    
    const button = document.getElementById('loginBtn');
    const loader = document.getElementById('btnLoader');
    const btnText = button.querySelector('.btn-text');
    
    // Показываем лоадер
    button.style.pointerEvents = 'none';
    btnText.style.opacity = '0.5';
    loader.style.display = 'flex';
    
    // Имитация загрузки (в реальном проекте замените на реальный fetch)
    setTimeout(() => {
        // Форма отправится сама через PHP
        // Этот таймаут только для демонстрации анимации
    }, 1500);
}

// Обработка регистрации
function handleRegistration(e) {
    e.preventDefault();
    
    const form = e.target;
    const formData = new FormData(form);
    const password = formData.get('password');
    const password2 = formData.get('password2');
    
    // Валидация
    if (password !== password2) {
        alert('Пароли не совпадают!');
        return;
    }
    
    if (password.length < 6) {
        alert('Пароль должен содержать минимум 6 символов');
        return;
    }
    
    // AJAX запрос на регистрацию
    fetch('api/register.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Успешная регистрация
            hideRegistration();
            
            // Показать сообщение об успехе
            const successAlert = document.createElement('div');
            successAlert.className = 'cyber-alert success';
            successAlert.innerHTML = `
                <i class="fas fa-check-circle"></i>
                <span>Регистрация успешна! Теперь войдите в систему.</span>
                <button class="alert-close" onclick="this.parentElement.remove()">×</button>
            `;
            successAlert.style.background = 'rgba(0, 255, 136, 0.1)';
            successAlert.style.border = '1px solid rgba(0, 255, 136, 0.3)';
            successAlert.style.color = '#00ff88';
            
            const form = document.querySelector('.cyber-form');
            if (form.querySelector('.cyber-alert')) {
                form.querySelector('.cyber-alert').remove();
            }
            form.prepend(successAlert);
            
            // Автоочистка
            setTimeout(() => {
                if (successAlert.parentElement) {
                    successAlert.remove();
                }
            }, 5000);
        } else {
            alert('Ошибка: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Ошибка:', error);
        alert('Ошибка соединения с сервером');
    });
}

// Эффект частиц
function initParticles() {
    const container = document.getElementById('particles');
    if (!container) return;
    
    const colors = ['#6f5ebc', '#00c8ff', '#8a8aff', '#ff66cc'];
    
    for (let i = 0; i < 50; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        
        // Случайные параметры
        const size = Math.random() * 4 + 1;
        const color = colors[Math.floor(Math.random() * colors.length)];
        const x = Math.random() * 100;
        const y = Math.random() * 100;
        const duration = Math.random() * 20 + 10;
        const delay = Math.random() * 5;
        
        // Установка стилей
        particle.style.cssText = `
            position: absolute;
            width: ${size}px;
            height: ${size}px;
            background: ${color};
            border-radius: 50%;
            left: ${x}%;
            top: ${y}%;
            opacity: ${Math.random() * 0.3 + 0.1};
            filter: blur(${size / 2}px);
            animation: particle-float ${duration}s infinite ease-in-out ${delay}s;
        `;
        
        container.appendChild(particle);
    }
    
    // Добавляем CSS для анимации
    const style = document.createElement('style');
    style.textContent = `
        @keyframes particle-float {
            0%, 100% { transform: translateY(0) translateX(0); }
            25% { transform: translateY(-20px) translateX(10px); }
            50% { transform: translateY(-40px) translateX(-10px); }
            75% { transform: translateY(-20px) translateX(20px); }
        }
    `;
    document.head.appendChild(style);
}

// Эффект параллакса для карточки
document.addEventListener('mousemove', function(e) {
    const card = document.querySelector('.cyber-card');
    if (!card) return;
    
    const xAxis = (window.innerWidth / 2 - e.pageX) / 25;
    const yAxis = (window.innerHeight / 2 - e.pageY) / 25;
    
    card.style.transform = `rotateY(${xAxis}deg) rotateX(${yAxis}deg)`;
});

// Сброс трансформации при уходе мыши
document.addEventListener('mouseleave', function() {
    const card = document.querySelector('.cyber-card');
    if (card) {
        card.style.transform = 'rotateY(0deg) rotateX(0deg)';
        card.style.transition = 'transform 0.5s ease';
        setTimeout(() => {
            card.style.transition = '';
        }, 500);
    }
});