// Основные функции для страницы авторизации

// 1. Переключение видимости пароля
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);
}

// 2. Переключение фона (видео/изображение)
function setBackground(type) {
    const bgVideo = document.getElementById('bgVideo');
    const bgImage = document.getElementById('bgImage');
    const buttons = document.querySelectorAll('.toggle-btn');
    
    // Обновляем активную кнопку
    buttons.forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    
    // Переключаем фон
    if (type === 'video') {
        bgVideo.style.display = 'block';
        bgImage.style.display = 'none';
    } else {
        bgVideo.style.display = 'none';
        bgImage.style.display = 'block';
    }
}

// 3. Модальное окно регистрации
function showRegister() {
    document.getElementById('registerModal').style.display = 'flex';
}

function hideRegister() {
    document.getElementById('registerModal').style.display = 'none';
}

// 4. Обработка формы регистрации (AJAX)
document.addEventListener('DOMContentLoaded', function() {
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const password = formData.get('password');
            const password2 = formData.get('password2');
            
            // Проверка паролей
            if (password !== password2) {
                alert('Пароли не совпадают');
                return;
            }
            
            if (password.length < 6) {
                alert('Пароль должен быть не менее 6 символов');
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
                    alert('Регистрация успешна! Теперь войдите в систему.');
                    hideRegister();
                } else {
                    alert('Ошибка: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Ошибка соединения с сервером');
            });
        });
    }
    
    // 5. Обработка основной формы входа
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function() {
            const btn = document.getElementById('loginBtn');
            const loader = document.getElementById('btnLoader');
            
            // Показываем лоадер
            btn.disabled = true;
            loader.style.display = 'block';
            document.querySelector('.btn-text').style.opacity = '0.5';
        });
    }
});

// 6. Восстановление пароля
function showForgotPassword() {
    const email = prompt('Введите ваш email для восстановления пароля:');
    if (email) {
        // Простая валидация email
        if (!email.includes('@') || !email.includes('.')) {
            alert('Пожалуйста, введите корректный email');
            return;
        }
        
        // Отправка запроса на восстановление
        fetch('api/forgot-password.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ email: email })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Инструкция по восстановлению пароля отправлена на ваш email.');
            } else {
                alert('Ошибка: ' + data.message);
            }
        })
        .catch(() => {
            alert('Ошибка соединения. Попробуйте позже.');
        });
    }
}

// 7. Сохранение предпочтений в localStorage
function savePreferences() {
    const bgType = document.querySelector('.toggle-btn.active').dataset.type || 'video';
    localStorage.setItem('crm_bg_type', bgType);
}

// 8. Загрузка предпочтений при старте
window.addEventListener('load', function() {
    const savedBgType = localStorage.getItem('crm_bg_type');
    if (savedBgType && savedBgType === 'image') {
        setBackground('image');
    }
});