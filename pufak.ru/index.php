<?php
// ======================
// НАСТРОЙКА ОТЛАДКИ И СЕССИИ
// ======================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Настройка сессии
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'] ?? '',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    @session_start();
}

// ======================
// ПРОВЕРКА КОНФИГУРАЦИИ БД
// ======================
$config_file = __DIR__ . '/config/database.php';
$db_config_exists = file_exists($config_file);

if (!$db_config_exists) {
    // Если нет конфигурации, показываем сообщение
    $show_install_message = true;
} else {
    // Подключаем конфигурацию и функции авторизации
    require_once $config_file;
    require_once 'includes/auth.php';
    
    // Проверяем авторизацию
    $user = checkAuth();
    if ($user) {
        header('Location: dashboard.php');
        exit;
    }
}

// ======================
// ОБРАБОТКА ФОРМЫ ВХОДА
// ======================
$error = '';
$debug_info = '';
$username_value = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db_config_exists) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // Сохраняем имя пользователя для повторного заполнения
    $username_value = htmlspecialchars($username);
    
    // Отладочная информация
    $debug_info .= "📝 Получены данные формы<br>";
    $debug_info .= " - Логин: $username<br>";
    $debug_info .= " - Пароль: " . str_repeat('*', strlen($password)) . "<br>";
    $debug_info .= " - Запомнить: " . ($remember ? 'Да' : 'Нет') . "<br>";
    
    if (empty($username) || empty($password)) {
        $error = 'Заполните все поля';
        $debug_info .= "❌ Ошибка: не все поля заполнены<br>";
    } else {
        $debug_info .= "🔐 Вызов loginUser()...<br>";
        
        try {
            $result = loginUser($username, $password, $remember);
            
            $debug_info .= "✅ Результат авторизации получен<br>";
            
            if ($result['success']) {
                $debug_info .= "🎉 Авторизация успешна!<br>";
                $debug_info .= " - ID пользователя: " . ($_SESSION['user_id'] ?? 'не установлен') . "<br>";
                $debug_info .= " - Логин: " . ($_SESSION['user_login'] ?? 'не установлен') . "<br>";
                
                // Перенаправление в CRM
                header('Location: dashboard.php');
                exit;
            } else {
                $error = $result['message'];
                $debug_info .= "❌ Ошибка авторизации: " . $result['message'] . "<br>";
            }
        } catch (Exception $e) {
            $error = 'Ошибка соединения с базой данных';
            $debug_info .= "💥 Исключение: " . $e->getMessage() . "<br>";
        }
    }
}

// Режим отладки
$show_debug = isset($_GET['debug']);
?>
<!DOCTYPE html>
<html lang="ru" class="dark-theme">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS CRM | Вход в систему</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@300;400&display=swap" rel="stylesheet">
    <style>
        /* Панель отладки */
        .debug-panel {
            position: fixed;
            bottom: 10px;
            right: 10px;
            background: rgba(0, 20, 10, 0.95);
            color: #00ff88;
            padding: 15px;
            border-radius: 10px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            max-width: 600px;
            max-height: 400px;
            overflow: auto;
            border: 1px solid #00ff88;
            box-shadow: 0 0 20px rgba(0, 255, 136, 0.3);
            z-index: 9999;
            display: <?php echo $show_debug ? 'block' : 'none'; ?>;
            line-height: 1.4;
        }
        
        .debug-panel hr {
            border: none;
            border-top: 1px solid rgba(0, 255, 136, 0.3);
            margin: 10px 0;
        }
        
        .debug-toggle {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #6f5ebc, #00c8ff);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10000;
            box-shadow: 0 5px 15px rgba(111, 94, 188, 0.4);
            transition: all 0.3s;
            font-size: 20px;
        }
        
        .debug-toggle:hover {
            transform: scale(1.1);
            box-shadow: 0 0 20px rgba(0, 200, 255, 0.6);
        }
        
        .install-message {
            background: rgba(255, 200, 0, 0.1);
            border: 1px solid rgba(255, 200, 0, 0.3);
            color: #ffcc00;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .install-message a {
            color: #00c8ff;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            margin-top: 10px;
            padding: 10px 20px;
            background: rgba(0, 200, 255, 0.1);
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .install-message a:hover {
            background: rgba(0, 200, 255, 0.2);
            transform: translateY(-2px);
        }
        
        /* Анимация загрузки */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .cyber-container {
            animation: fadeIn 0.8s ease-out;
        }
    </style>
</head>
<body>
    <!-- Панель отладки -->
    <div class="debug-panel" id="debugPanel">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
            <strong style="color: #00ff88; font-size: 14px;">🔧 ПАНЕЛЬ ОТЛАДКИ</strong>
            <button onclick="toggleDebug()" style="background: none; border: none; color: #00ff88; cursor: pointer; font-size: 16px;">✕</button>
        </div>
        
        <div style="margin-bottom: 10px;">
            <strong style="color: #00c8ff;">📊 СИСТЕМНАЯ ИНФОРМАЦИЯ:</strong><br>
            PHP: <?php echo phpversion(); ?><br>
            Сессия: <?php echo session_status() === PHP_SESSION_ACTIVE ? '🟢 Активна' : '🔴 Не активна'; ?><br>
            ID сессии: <?php echo session_id(); ?><br>
            Конфиг БД: <?php echo $db_config_exists ? '✅ Найден' : '❌ Не найден'; ?>
        </div>
        
        <?php if (!empty($debug_info)): ?>
            <hr>
            <div style="margin-bottom: 10px;">
                <strong style="color: #ff66cc;">📝 ОТЛАДОЧНАЯ ИНФОРМАЦИЯ:</strong><br>
                <?php echo $debug_info; ?>
            </div>
        <?php endif; ?>
        
        <hr>
        <div style="margin-bottom: 10px;">
            <strong style="color: #8a8aff;">🍪 ДАННЫЕ СЕССИИ:</strong><br>
            <pre style="margin: 5px 0; font-size: 11px; overflow: auto;"><?php echo htmlspecialchars(print_r($_SESSION, true)); ?></pre>
        </div>
        
        <hr>
        <div>
            <strong style="color: #ff9966;">🔗 БЫСТРЫЕ ДЕЙСТВИЯ:</strong><br>
            <div style="display: flex; gap: 10px; margin-top: 10px;">
                <button onclick="location.href='check-db.php'" style="padding: 5px 10px; background: rgba(0, 200, 255, 0.2); border: 1px solid #00c8ff; color: #00c8ff; border-radius: 5px; cursor: pointer; font-size: 11px;">Проверить БД</button>
                <button onclick="location.href='setup-database.php'" style="padding: 5px 10px; background: rgba(111, 94, 188, 0.2); border: 1px solid #6f5ebc; color: #8a8aff; border-radius: 5px; cursor: pointer; font-size: 11px;">Установить БД</button>
                <button onclick="clearSession()" style="padding: 5px 10px; background: rgba(255, 50, 50, 0.2); border: 1px solid #ff6666; color: #ff6666; border-radius: 5px; cursor: pointer; font-size: 11px;">Очистить сессию</button>
            </div>
        </div>
    </div>
    
    <!-- Кнопка отладки -->
    <div class="debug-toggle" onclick="toggleDebug()" title="Ctrl+D для отладки">
        <i class="fas fa-bug"></i>
    </div>
    
    <!-- Анимированный фон с частицами -->
    <div class="particles-bg" id="particles"></div>
    
    <!-- Голографический эффект -->
    <div class="hologram-effect"></div>
    
    <!-- Плавающие элементы -->
    <div class="floating-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
        <div class="shape shape-4"></div>
    </div>

    <!-- Главный контейнер -->
    <div class="cyber-container">
        <!-- Голографический логотип -->
        <div class="hologram-logo">
            <div class="logo-glow"></div>
            <h1 class="logo-text">
                <span class="logo-main">NEXUS</span>
                <span class="logo-sub">PERSONAL CRM</span>
            </h1>
            <div class="scan-line"></div>
        </div>

        <!-- Карточка авторизации -->
        <div class="cyber-card">
            <?php if (!$db_config_exists): ?>
                <!-- Сообщение об отсутствии конфигурации -->
                <div class="install-message">
                    <i class="fas fa-database" style="font-size: 2em; margin-bottom: 10px;"></i>
                    <h3 style="margin: 10px 0; color: #ffcc00;">База данных не настроена</h3>
                    <p>Для работы системы необходимо настроить базу данных MySQL.</p>
                    <a href="setup-database.php">
                        <i class="fas fa-cogs"></i> Запустить установку базы данных
                    </a>
                </div>
            <?php endif; ?>
            
            <!-- Индикатор состояния -->
            <div class="card-status">
                <div class="status-led <?php echo $db_config_exists ? 'active' : 'inactive'; ?>"></div>
                <span class="status-text">
                    <?php echo $db_config_exists ? 'Онлайн • Система готова' : 'Оффлайн • Требуется настройка'; ?>
                </span>
            </div>

            <!-- Заголовок -->
            <div class="card-header">
                <h2><i class="fas fa-terminal"></i> ДОСТУП К СИСТЕМЕ</h2>
                <div class="header-line"></div>
            </div>

            <?php if ($db_config_exists): ?>
            <!-- Форма входа -->
            <form method="POST" action="" class="cyber-form" id="loginForm">
                <?php if ($error): ?>
                    <div class="cyber-alert error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                        <button type="button" class="alert-close" onclick="this.parentElement.remove()">×</button>
                    </div>
                <?php endif; ?>

                <!-- Поле логина -->
                <div class="input-group cyber-input">
                    <label for="username">
                        <i class="fas fa-user-astronaut"></i>
                        <span>ИДЕНТИФИКАТОР</span>
                    </label>
                    <div class="input-wrapper">
                        <input type="text" 
                               id="username" 
                               name="username" 
                               placeholder="admin" 
                               required
                               autocomplete="username"
                               value="<?php echo $username_value; ?>"
                               onfocus="this.parentElement.classList.add('focused')"
                               onblur="this.parentElement.classList.remove('focused')">
                        <div class="input-glow"></div>
                        <div class="input-border"></div>
                    </div>
                </div>

                <!-- Поле пароля -->
                <div class="input-group cyber-input">
                    <label for="password">
                        <i class="fas fa-key"></i>
                        <span>КОД ДОСТУПА</span>
                    </label>
                    <div class="input-wrapper">
                        <input type="password" 
                               id="password" 
                               name="password" 
                               placeholder="••••••••" 
                               required
                               autocomplete="current-password"
                               onfocus="this.parentElement.classList.add('focused')"
                               onblur="this.parentElement.classList.remove('focused')">
                        <button type="button" class="password-toggle" onclick="togglePassword()">
                            <i class="fas fa-eye"></i>
                        </button>
                        <div class="input-glow"></div>
                        <div class="input-border"></div>
                    </div>
                </div>

                <!-- Опции -->
                <div class="form-options">
                    <label class="cyber-checkbox">
                        <input type="checkbox" id="remember" name="remember">
                        <div class="checkbox-box">
                            <div class="checkbox-inner"></div>
                        </div>
                        <span>СОХРАНИТЬ СЕССИЮ</span>
                    </label>
                    <a href="#recover" class="cyber-link" onclick="showRecovery()">
                        <i class="fas fa-unlock-alt"></i>
                        ВОССТАНОВИТЬ ДОСТУП
                    </a>
                </div>

                <!-- Кнопка входа -->
                <button type="submit" class="cyber-button primary" id="loginBtn">
                    <span class="btn-content">
                        <i class="fas fa-sign-in-alt"></i>
                        <span class="btn-text">ИНИЦИИРОВАТЬ ВХОД</span>
                    </span>
                    <div class="btn-glow"></div>
                    <div class="btn-border"></div>
                    <div class="btn-loader" id="btnLoader">
                        <div class="loader-dots">
                            <div class="dot"></div>
                            <div class="dot"></div>
                            <div class="dot"></div>
                        </div>
                    </div>
                </button>

                <!-- Тестовая кнопка -->
                <button type="button" class="cyber-button secondary" onclick="fillTestCredentials()" style="margin-top: 15px;">
                    <i class="fas fa-vial"></i> ИСПОЛЬЗОВАТЬ ТЕСТОВЫЕ ДАННЫЕ
                </button>
                
                <!-- Информация для теста -->
                <div style="text-align: center; margin-top: 20px; padding: 15px; background: rgba(111, 94, 188, 0.1); border-radius: 10px; font-size: 0.9em;">
                    <i class="fas fa-info-circle" style="color: #00c8ff;"></i>
                    <span style="color: #8a8aff;">Тестовые данные: <strong>admin</strong> / <strong>admin123</strong></span>
                </div>

                <!-- Кнопка регистрации -->
                <button type="button" class="cyber-button secondary" onclick="showRegistration()" style="margin-top: 15px;">
                    <span class="btn-content">
                        <i class="fas fa-user-plus"></i>
                        <span class="btn-text">СОЗДАТЬ УЧЕТНУЮ ЗАПИСЬ</span>
                    </span>
                    <div class="btn-glow"></div>
                </button>
            </form>
            <?php endif; ?>

            <!-- Техническая информация -->
            <div class="tech-info">
                <div class="tech-item">
                    <i class="fas fa-shield-alt"></i>
                    <span>ШИФРОВАНИЕ AES-256</span>
                </div>
                <div class="tech-item">
                    <i class="fas fa-bolt"></i>
                    <span>ЗАДЕРЖКА: <span id="ping">-- ms</span></span>
                </div>
                <div class="tech-item">
                    <i class="fas fa-code"></i>
                    <span>PHP <?php echo phpversion(); ?></span>
                </div>
            </div>
        </div>

        <!-- Системные сообщения -->
        <div class="system-messages">
            <div class="message">
                <i class="fas fa-server"></i>
                <span>СЕРВЕР: <?php echo $db_config_exists ? 'ONLINE' : 'CONFIG REQUIRED'; ?></span>
            </div>
            <div class="message">
                <i class="fas fa-database"></i>
                <span>БД: <?php echo $db_config_exists ? 'READY' : 'NOT CONFIGURED'; ?></span>
            </div>
            <div class="message">
                <i class="fas fa-clock"></i>
                <span>ВРЕМЯ: <span id="currentTime">--:--:--</span></span>
            </div>
        </div>
    </div>

    <!-- Модальное окно регистрации -->
    <div class="cyber-modal" id="registrationModal">
        <div class="modal-overlay" onclick="hideRegistration()"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> РЕГИСТРАЦИЯ УЧЕТНОЙ ЗАПИСИ</h3>
                <button class="modal-close" onclick="hideRegistration()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="registerForm" class="cyber-form">
                <div class="grid-2">
                    <div class="input-group cyber-input">
                        <label><i class="fas fa-id-card"></i> ИМЯ ПОЛЬЗОВАТЕЛЯ</label>
                        <div class="input-wrapper">
                            <input type="text" name="username" required placeholder="min 3 символа">
                            <div class="input-glow"></div>
                        </div>
                    </div>
                    
                    <div class="input-group cyber-input">
                        <label><i class="fas fa-envelope"></i> EMAIL</label>
                        <div class="input-wrapper">
                            <input type="email" name="email" required placeholder="email@example.com">
                            <div class="input-glow"></div>
                        </div>
                    </div>
                </div>
                
                <div class="input-group cyber-input">
                    <label><i class="fas fa-signature"></i> ПОЛНОЕ ИМЯ</label>
                    <div class="input-wrapper">
                        <input type="text" name="full_name" placeholder="Иван Иванов">
                        <div class="input-glow"></div>
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="input-group cyber-input">
                        <label><i class="fas fa-key"></i> ПАРОЛЬ</label>
                        <div class="input-wrapper">
                            <input type="password" name="password" required placeholder="min 6 символов">
                            <div class="input-glow"></div>
                        </div>
                    </div>
                    
                    <div class="input-group cyber-input">
                        <label><i class="fas fa-redo"></i> ПОДТВЕРЖДЕНИЕ</label>
                        <div class="input-wrapper">
                            <input type="password" name="password2" required placeholder="повторите пароль">
                            <div class="input-glow"></div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="cyber-button secondary" onclick="hideRegistration()">
                        ОТМЕНА
                    </button>
                    <button type="submit" class="cyber-button primary">
                        <i class="fas fa-check"></i> ПОДТВЕРДИТЬ РЕГИСТРАЦИЮ
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Скрипты -->
    <script src="assets/js/particles.js"></script>
    <script>
    // ======================
    // ОСНОВНЫЕ ФУНКЦИИ
    // ======================
    
    // Переключение отладки
    function toggleDebug() {
        const panel = document.getElementById('debugPanel');
        const isVisible = panel.style.display === 'block';
        panel.style.display = isVisible ? 'none' : 'block';
        
        const url = new URL(window.location);
        if (!isVisible) {
            url.searchParams.set('debug', '1');
        } else {
            url.searchParams.delete('debug');
        }
        window.history.replaceState({}, '', url);
    }
    
    // Горячая клавиша Ctrl+D
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'd') {
            e.preventDefault();
            toggleDebug();
        }
    });
    
    // Заполнение тестовых данных
    function fillTestCredentials() {
        document.getElementById('username').value = 'admin';
        document.getElementById('password').value = 'admin123';
        document.getElementById('remember').checked = true;
        
        // Показать уведомление
        showNotification('Тестовые данные заполнены! Нажмите "ИНИЦИИРОВАТЬ ВХОД"', 'info');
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
    
    // Показать уведомление
    function showNotification(message, type = 'info') {
        const colors = {
            info: { bg: 'rgba(0, 200, 255, 0.1)', border: 'rgba(0, 200, 255, 0.3)', color: '#00c8ff' },
            success: { bg: 'rgba(0, 255, 136, 0.1)', border: 'rgba(0, 255, 136, 0.3)', color: '#00ff88' },
            error: { bg: 'rgba(255, 50, 50, 0.1)', border: 'rgba(255, 50, 50, 0.3)', color: '#ff6666' }
        };
        
        const alert = document.createElement('div');
        alert.className = 'cyber-alert';
        alert.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-triangle' : 'info-circle'}"></i>
            <span>${message}</span>
            <button class="alert-close" onclick="this.parentElement.remove()">×</button>
        `;
        
        const style = colors[type] || colors.info;
        alert.style.background = style.bg;
        alert.style.border = `1px solid ${style.border}`;
        alert.style.color = style.color;
        
        const form = document.querySelector('.cyber-form');
        const existingAlert = form.querySelector('.cyber-alert');
        if (existingAlert) {
            existingAlert.remove();
        }
        form.prepend(alert);
        
        if (type !== 'error') {
            setTimeout(() => {
                if (alert.parentElement) {
                    alert.remove();
                }
            }, 5000);
        }
    }
    
    // Восстановление пароля
    function showRecovery() {
        const email = prompt('Введите ваш email для восстановления пароля:', '');
        if (email && email.includes('@')) {
            fetch('api/forgot-password.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: email })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Инструкция отправлена на ваш email', 'success');
                } else {
                    showNotification(data.message || 'Ошибка отправки', 'error');
                }
            })
            .catch(() => {
                showNotification('Ошибка соединения с сервером', 'error');
            });
        }
    }
    
    // Регистрация
    function showRegistration() {
        document.getElementById('registrationModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function hideRegistration() {
        document.getElementById('registrationModal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    // Обработка формы регистрации
    document.getElementById('registerForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const password = formData.get('password');
        const password2 = formData.get('password2');
        
        if (password !== password2) {
            showNotification('Пароли не совпадают!', 'error');
            return;
        }
        
        if (password.length < 6) {
            showNotification('Пароль должен содержать минимум 6 символов', 'error');
            return;
        }
        
        fetch('api/register.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Регистрация успешна! Теперь войдите в систему.', 'success');
                hideRegistration();
                this.reset();
            } else {
                showNotification(data.message || 'Ошибка регистрации', 'error');
            }
        })
        .catch(() => {
            showNotification('Ошибка соединения с сервером', 'error');
        });
    });
    
    // Обработка формы входа
    document.getElementById('loginForm')?.addEventListener('submit', function() {
        const button = document.getElementById('loginBtn');
        const loader = document.getElementById('btnLoader');
        const btnText = button.querySelector('.btn-text');
        
        button.style.pointerEvents = 'none';
        btnText.style.opacity = '0.5';
        loader.style.display = 'flex';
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
            const update = () => {
                const ping = Math.floor(Math.random() * 20) + 10;
                pingElement.textContent = `${ping}ms`;
                pingElement.style.color = ping < 20 ? '#00ff88' : ping < 30 ? '#ffcc00' : '#ff6666';
            };
            update();
            setInterval(update, 3000);
        }
    }
    
    // Очистка сессии
    function clearSession() {
        fetch('api/clear-session.php', { method: 'POST' })
        .then(() => {
            showNotification('Сессия очищена. Перезагрузите страницу.', 'info');
            setTimeout(() => location.reload(), 2000);
        });
    }
    
    // ======================
    // ИНИЦИАЛИЗАЦИЯ ПРИ ЗАГРУЗКЕ
    // ======================
    document.addEventListener('DOMContentLoaded', function() {
        // Обновление времени
        updateTime();
        setInterval(updateTime, 1000);
        
        // Пинг
        simulatePing();
        
        // Фокус на поле ввода
        const usernameInput = document.getElementById('username');
        if (usernameInput && !usernameInput.value) {
            usernameInput.focus();
        }
        
        // Проверка поддержки localStorage
        try {
            localStorage.setItem('test', 'test');
            localStorage.removeItem('test');
        } catch (e) {
            showNotification('LocalStorage недоступен. Некоторые функции могут не работать.', 'error');
        }
        
        // Проверка поддержки fetch
        if (!window.fetch) {
            showNotification('Ваш браузер устарел. Рекомендуем обновить его.', 'error');
        }
        
        // Сохранение предпочтений
        const savedUsername = localStorage.getItem('crm_last_username');
        if (savedUsername && usernameInput && !usernameInput.value) {
            usernameInput.value = savedUsername;
        }
        
        // Сохранение имени при вводе
        usernameInput?.addEventListener('change', function() {
            localStorage.setItem('crm_last_username', this.value);
        });
    });
    
    // ======================
    // ОБРАБОТКА ОШИБОК
    // ======================
    window.onerror = function(msg, url, lineNo, columnNo, error) {
        console.error('JavaScript ошибка:', msg, url, lineNo, error);
        return false;
    };
    
    window.addEventListener('unhandledrejection', function(event) {
        console.error('Необработанное Promise исключение:', event.reason);
    });
    </script>
</body>
</html>